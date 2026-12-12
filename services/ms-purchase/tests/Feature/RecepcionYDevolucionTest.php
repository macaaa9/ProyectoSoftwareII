<?php

namespace Tests\Feature;

use App\Models\PurchaseOrder;
use App\Models\PurchaseReceipt;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Recepción de mercancía (RF06) y devoluciones a proveedor (RF13). ms-inventory se simula. */
class RecepcionYDevolucionTest extends TestCase
{
    use RefreshDatabase;

    /** Respuesta de ms-inventory: un código HTTP, o null si no responde */
    private ?int $inventario = 201;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake(['*/api/inventory/operations' => function () {
            if ($this->inventario === null) {
                throw new ConnectionException('timeout');
            }

            return Http::response($this->inventario === 422 ? ['message' => 'Stock insuficiente'] : [], $this->inventario);
        }]);
        $this->withHeaders(['X-User-Id' => '7']);
    }

    private function orden(string $estado = 'sent'): PurchaseOrder
    {
        $proveedor = Supplier::create(['name' => 'P', 'tax_id' => uniqid()]);
        $orden = PurchaseOrder::create(['supplier_id' => $proveedor->id, 'status' => $estado, 'total' => 0]);
        $orden->items()->createMany([
            ['product_id' => 1, 'quantity' => 20, 'unit_price' => 10],
            ['product_id' => 2, 'quantity' => 4, 'unit_price' => 10],
        ]);

        return $orden;
    }

    private function recibir(PurchaseOrder $orden, array $cantidades)
    {
        return $this->postJson("/api/purchase-orders/{$orden->id}/receipts", [
            'items' => array_map(fn ($p, $c) => ['product_id' => $p, 'quantity' => $c], array_keys($cantidades), $cantidades),
        ]);
    }

    private function devolver(PurchaseOrder $orden, int $producto, int $cantidad)
    {
        return $this->postJson("/api/purchase-orders/{$orden->id}/returns", [
            'product_id' => $producto, 'quantity' => $cantidad, 'reason' => 'Defectuoso',
        ]);
    }

    private function recibido(PurchaseOrder $orden): array
    {
        return $orden->items()->orderBy('product_id')->pluck('received_quantity')->all();
    }

    public function test_recepcion_parcial_y_luego_completa(): void
    {
        $orden = $this->orden();

        $this->recibir($orden, [1 => 5])->assertCreated()
            ->assertJsonPath('status', 'partially_received')->assertJsonPath('items.0.pending_quantity', 15);
        $this->recibir($orden, [1 => 15, 2 => 4])->assertCreated()->assertJsonPath('status', 'received');
        $this->assertSame([20, 4], $this->recibido($orden));

        $this->recibir($orden, [1 => 1])->assertStatus(422);
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => $r->hasHeader('X-User-Id', '7') && $r['reference'] === "OC-{$orden->id}"
            && $r['concept'] === 'purchase_receipt' && $r['items'] === [['product_id' => 1, 'quantity' => 5]]);
    }

    public function test_recepciones_no_validas(): void
    {
        $orden = $this->orden();
        $this->recibir($orden, [1 => 21])->assertStatus(422)->assertJsonValidationErrors('items.0.quantity');
        $this->recibir($orden, [9 => 1])->assertStatus(422);
        $this->recibir($orden, [1 => 0])->assertStatus(422);
        $this->recibir($orden, [])->assertStatus(422);
        foreach (['pending', 'cancelled', 'received'] as $estado) {
            $this->recibir($this->orden($estado), [1 => 1])->assertStatus(422);
        }

        Http::assertNothingSent();
        $this->assertSame(0, PurchaseReceipt::count());
    }

    public function test_si_inventario_no_responde_queda_pendiente_y_se_reintenta_con_el_mismo_id(): void
    {
        $orden = $this->orden();

        foreach ([null, 500] as $sinRespuesta) {
            $this->inventario = $sinRespuesta;
            $orden = $this->orden();
            $this->recibir($orden, [1 => 5])->assertStatus(503)->assertJsonPath('pending', true);
            $this->assertSame([0, 0], $this->recibido($orden));
            $id = $orden->receipts()->value('operation_id');

            // Mientras tanto no se puede hacer otra operación ni cancelar la orden
            $this->recibir($orden, [1 => 5])->assertStatus(409);
            $this->devolver($orden, 1, 1)->assertStatus(409);
            $this->patchJson("/api/purchase-orders/{$orden->id}/status", ['status' => 'cancelled'])->assertStatus(422);

            $this->inventario = 201;
            $this->postJson("/api/purchase-orders/{$orden->id}/confirm-pending")->assertOk()
                ->assertJsonPath('status', 'partially_received')->assertJsonPath('receipts.0.status', 'completed');
            $this->assertSame($id, Http::recorded()->last()[0]['operation_id']);

            // Confirmar otra vez no hace nada
            $this->postJson("/api/purchase-orders/{$orden->id}/confirm-pending")->assertOk();
            $this->assertSame([5, 0], $this->recibido($orden));
        }
    }

    public function test_devolucion_a_proveedor(): void
    {
        $orden = $this->orden();
        $this->devolver($orden, 1, 1)->assertStatus(422)->assertJsonValidationErrors('quantity');
        $this->recibir($orden, [1 => 5])->assertCreated();

        $this->devolver($orden, 1, 3)->assertCreated()->assertJsonPath('returns.0.quantity', 3)->assertJsonPath('returns.0.user_id', 7);
        $this->devolver($orden, 1, 3)->assertStatus(422); // solo quedan 2
        $this->devolver($orden, 9, 1)->assertStatus(422);
        $this->postJson("/api/purchase-orders/{$orden->id}/returns", ['product_id' => 1, 'quantity' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('reason');
        $this->devolver($orden, 1, 2)->assertCreated();

        $this->assertSame([5, 0], $this->recibido($orden));
    }

    public function test_si_inventario_rechaza_no_queda_registro(): void
    {
        $orden = $this->orden();
        $this->recibir($orden, [1 => 5])->assertCreated();

        $this->inventario = 422;
        $this->devolver($orden, 1, 2)->assertStatus(422)->assertJsonPath('message', 'Stock insuficiente');
        $this->assertSame(0, SupplierReturn::count());

        $this->inventario = 201;
        $this->devolver($orden, 1, 2)->assertCreated();
    }

    public function test_enviar_y_cancelar(): void
    {
        $cambiar = fn ($o, $e) => $this->patchJson("/api/purchase-orders/{$o->id}/status", ['status' => $e]);

        $orden = $this->orden('pending');
        $cambiar($orden, 'sent')->assertOk();
        $cambiar($orden, 'cancelled')->assertOk();
        $cambiar($orden, 'sent')->assertStatus(422);
        $cambiar($this->orden('partially_received'), 'cancelled')->assertStatus(422);
        $cambiar($this->orden(), 'received')->assertStatus(422);
    }
}
