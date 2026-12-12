<?php

namespace Tests\Feature;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\EventPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Crear, enviar y cancelar una orden se informa a ms-auditoria (RNF18). */
class AuditoriaDeOrdenesTest extends TestCase
{
    use RefreshDatabase;

    private array $eventos = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['purchase.validate_products' => false]);
        $this->mock(EventPublisher::class)->shouldReceive('publish')
            ->andReturnUsing(function ($ruta, $tipo, $datos) {
                $this->eventos[] = [$ruta, $tipo, $datos];

                return true;
            });
        $this->withHeaders(['X-User-Id' => '7']);
    }

    private function crear(array $items = [['product_id' => 1, 'quantity' => 20, 'unit_price' => 10], ['product_id' => 2, 'quantity' => 4, 'unit_price' => 5]])
    {
        $proveedor = Supplier::firstOrCreate(['tax_id' => '1'], ['name' => 'Andina'])->fresh();

        return $this->postJson('/api/purchase-orders', ['supplier_id' => $proveedor->id, 'items' => $items]);
    }

    public function test_cada_cambio_de_la_orden_genera_un_evento(): void
    {
        $id = $this->crear()->assertCreated()->json('id');
        $this->patchJson("/api/purchase-orders/$id/status", ['status' => 'sent'])->assertOk();
        $this->patchJson("/api/purchase-orders/$id/status", ['status' => 'cancelled'])->assertOk();

        $this->assertSame(['creada', 'enviada', 'cancelada'], array_map(fn ($e) => $e[2]['accion'], $this->eventos));
        [$ruta, $tipo, $datos] = $this->eventos[0];
        $this->assertSame(['compras.orden.registrada', 'OrdenCompraRegistrada'], [$ruta, $tipo]);
        $this->assertSame([
            'orden_id' => $id, 'accion' => 'creada', 'motivo' => 'Orden creada · Andina', 'usuario_id' => 7,
            'items' => [['producto_id' => 1, 'cantidad' => 20], ['producto_id' => 2, 'cantidad' => 4]],
        ], $datos);
    }

    public function test_lo_que_se_rechaza_no_genera_eventos(): void
    {
        $this->crear([])->assertStatus(422);
        $id = $this->crear()->json('id');
        PurchaseOrder::whereKey($id)->update(['status' => 'received']);
        $this->eventos = [];

        $this->patchJson("/api/purchase-orders/$id/status", ['status' => 'cancelled'])->assertStatus(422);
        $this->assertSame([], $this->eventos);
    }
}
