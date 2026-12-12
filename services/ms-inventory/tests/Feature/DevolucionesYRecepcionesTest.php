<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Services\EventPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Devoluciones (RF13) y recepciones de compra (RF06) en el stock. */
class DevolucionesYRecepcionesTest extends TestCase
{
    use RefreshDatabase;

    private array $eventos = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(EventPublisher::class)->shouldReceive('publish')
            ->andReturnUsing(function ($ruta, $tipo, $datos) {
                $this->eventos[] = $datos;

                return true;
            });
        $this->withHeaders(['X-User-Id' => '7']);
    }

    private function item(int $producto, int $cantidad): void
    {
        InventoryItem::create(['product_id' => $producto, 'quantity' => $cantidad, 'minimum_stock' => 5]);
    }

    private function stock(int $producto): ?int
    {
        return InventoryItem::where('product_id', $producto)->value('quantity');
    }

    private function operar(string $concepto, array $cantidades, ?string $id = null)
    {
        return $this->postJson('/api/inventory/operations', [
            'operation_id' => $id ?? (string) Str::uuid(), 'concept' => $concepto, 'reference' => 'OC-4', 'description' => 'Motivo',
            'items' => array_map(fn ($p, $c) => ['product_id' => $p, 'quantity' => $c], array_keys($cantidades), $cantidades),
        ]);
    }

    public function test_la_devolucion_de_un_cliente_suma_stock_y_exige_motivo(): void
    {
        $this->item(1, 10);

        $this->postJson('/api/inventory/1/movements', ['type' => 'customer_return', 'quantity' => 2])
            ->assertStatus(422)->assertJsonValidationErrors('description');

        $this->postJson('/api/inventory/1/movements', [
            'type' => 'customer_return', 'quantity' => 2, 'description' => 'Color equivocado', 'reference' => 'FAC-12',
        ])->assertOk()->assertJsonPath('inventory.quantity', 12)
            ->assertJsonPath('movement.type', 'entry')->assertJsonPath('movement.concept', 'customer_return');

        $this->assertCount(1, $this->eventos);
        $this->assertSame(
            ['devolucion_cliente', 2, 10, 12, 'Color equivocado', 'FAC-12', 7],
            array_map(fn ($k) => $this->eventos[0][$k], ['tipo', 'cantidad', 'cantidad_anterior', 'cantidad_nueva', 'motivo', 'referencia', 'usuario_id'])
        );
    }

    public function test_los_movimientos_manuales_siguen_igual(): void
    {
        $this->item(1, 10);
        $mover = fn ($t, $n) => $this->postJson('/api/inventory/1/movements', ['type' => $t, 'quantity' => $n, 'reference_id' => 3]);

        $mover('entry', 5)->assertOk()->assertJsonPath('inventory.quantity', 15);
        $mover('exit', 20)->assertStatus(422)->assertJsonPath('available', 15);
        $mover('exit', 4)->assertOk()->assertJsonPath('inventory.quantity', 11);
        $mover('adjustment', 8)->assertOk()->assertJsonPath('inventory.quantity', 8);

        $this->assertSame(['entrada', 'salida', 'ajuste'], array_column($this->eventos, 'tipo'));
        $this->assertSame([5, 4, 3], array_column($this->eventos, 'cantidad'));
        $this->assertSame('REF-3', $this->eventos[0]['referencia']);
    }

    public function test_la_recepcion_suma_todos_los_productos_y_da_de_alta_los_nuevos(): void
    {
        $this->item(1, 10);

        $this->operar('purchase_receipt', [2 => 30, 1 => 5])->assertCreated()->assertJsonCount(2, 'data');

        $this->assertSame([15, 30], [$this->stock(1), $this->stock(2)]);
        $this->assertSame(['recepcion_mercancia', 'recepcion_mercancia'], array_column($this->eventos, 'tipo'));
        $this->assertSame(['OC-4', 'OC-4'], array_column($this->eventos, 'referencia'));
    }

    public function test_repetir_una_operacion_no_mueve_el_stock_dos_veces(): void
    {
        $this->item(1, 10);
        $id = (string) Str::uuid();

        $this->operar('purchase_receipt', [1 => 5], $id)->assertCreated();
        $this->operar('purchase_receipt', [1 => 5], $id)->assertOk()->assertJsonPath('repeated', true);

        $this->assertSame(15, $this->stock(1));
        $this->assertSame(1, StockMovement::count());
        $this->assertCount(1, $this->eventos);
    }

    public function test_la_devolucion_a_proveedor_resta_todo_o_nada(): void
    {
        $this->item(1, 10);
        $this->item(2, 1);

        $this->operar('supplier_return', [1 => 3, 2 => 2])->assertStatus(422)->assertJsonPath('available', 1);
        $this->operar('supplier_return', [9 => 1])->assertStatus(422);
        $this->assertSame([10, 1], [$this->stock(1), $this->stock(2)]);
        $this->assertSame([], $this->eventos);

        $this->operar('supplier_return', [1 => 10])->assertCreated();
        $this->assertSame(0, $this->stock(1));
        $this->assertSame(['devolucion_proveedor', 'agotado'], [$this->eventos[0]['tipo'], $this->eventos[0]['estado']]);
    }
}
