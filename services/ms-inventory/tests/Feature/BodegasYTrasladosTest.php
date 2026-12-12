<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Services\EventPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Bodegas (RF05) y traslados (RF04, RF19). La bodega 1 es la principal. */
class BodegasYTrasladosTest extends TestCase
{
    use RefreshDatabase;

    private array $eventos = [];

    private int $norte;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(EventPublisher::class)->shouldReceive('publish')
            ->andReturnUsing(function ($ruta, $tipo, $datos) {
                $this->eventos[] = $datos;

                return true;
            });
        $this->withHeaders(['X-User-Id' => '7']);
        $this->norte = $this->postJson('/api/warehouses', ['name' => 'Norte', 'location' => 'Calle 1'])->assertCreated()->json('data.id');
        $this->postJson('/api/inventory', ['product_id' => 1, 'quantity' => 50, 'minimum_stock' => 5])->assertCreated();
        $this->eventos = [];
    }

    /** Saldos [principal, norte]; de paso comprueba que suman el total del producto */
    private function saldos(): array
    {
        $saldos = Stock::where('product_id', 1)->pluck('quantity', 'warehouse_id');
        $this->assertSame(InventoryItem::where('product_id', 1)->value('quantity'), $saldos->sum());

        return [$saldos[1] ?? 0, $saldos[$this->norte] ?? 0];
    }

    private function trasladar(int $cantidad, int $de, int $a)
    {
        return $this->postJson('/api/inventory/1/transfers', [
            'from_warehouse_id' => $de, 'to_warehouse_id' => $a, 'quantity' => $cantidad, 'description' => 'Surtir',
        ]);
    }

    private function mover(string $tipo, int $cantidad, ?int $bodega = null)
    {
        return $this->postJson('/api/inventory/1/movements', ['type' => $tipo, 'quantity' => $cantidad, 'warehouse_id' => $bodega]);
    }

    public function test_un_traslado_mueve_unidades_sin_cambiar_el_total(): void
    {
        $this->trasladar(20, 1, $this->norte)->assertOk()->assertJsonPath('inventory.quantity', 50)->assertJsonPath('movement.type', 'transfer');
        $this->assertSame([30, 20], $this->saldos());

        $this->assertCount(1, $this->eventos);
        $e = $this->eventos[0];
        $this->assertSame(['traslado', 1, $this->norte, 20, 'Bodega principal → Norte · Surtir', 7],
            [$e['tipo'], $e['bodega_id'], $e['bodega_destino_id'], $e['cantidad'], $e['motivo'], $e['usuario_id']]);
        $this->assertSame([
            ['bodega_id' => 1, 'cantidad' => 30, 'estado' => 'disponible'],
            ['bodega_id' => $this->norte, 'cantidad' => 20, 'estado' => 'disponible'],
        ], $e['saldos']);

        $this->getJson('/api/inventory/1')->assertJsonPath('data.warehouses.1', ['warehouse_id' => $this->norte, 'name' => 'Norte', 'quantity' => 20]);
    }

    public function test_un_traslado_invalido_no_cambia_nada(): void
    {
        $this->trasladar(100, 1, $this->norte)->assertStatus(422)->assertJsonPath('available', 50);
        $this->trasladar(1, $this->norte, 1)->assertStatus(422)->assertJsonPath('available', 0);
        $this->trasladar(1, 1, 1)->assertStatus(422)->assertJsonValidationErrors('to_warehouse_id');
        $this->trasladar(1, 1, 999)->assertStatus(422)->assertJsonValidationErrors('to_warehouse_id');
        $this->trasladar(0, 1, $this->norte)->assertStatus(422);
        $this->postJson('/api/inventory/9/transfers', ['from_warehouse_id' => 1, 'to_warehouse_id' => $this->norte, 'quantity' => 1])->assertNotFound();

        $this->assertSame([50, 0], $this->saldos());
        $this->assertSame([0, []], [StockMovement::where('type', 'transfer')->count(), $this->eventos]);
    }

    public function test_los_movimientos_afectan_solo_a_su_bodega(): void
    {
        $this->trasladar(20, 1, $this->norte);

        $this->mover('entry', 5, $this->norte)->assertOk()->assertJsonPath('inventory.quantity', 55);
        $this->assertSame([30, 25], $this->saldos());
        // Hay 55 en total, pero solo 25 en Norte
        $this->mover('exit', 40, $this->norte)->assertStatus(422)->assertJsonPath('available', 25);
        $this->mover('exit', 25, $this->norte)->assertOk();
        $this->assertSame([30, 0], $this->saldos());
        $this->mover('adjustment', 12, $this->norte)->assertOk()->assertJsonPath('inventory.quantity', 42);
        $this->assertSame([30, 12], $this->saldos());
        $this->mover('exit', 10)->assertOk(); // sin bodega: la principal
        $this->assertSame([20, 12], $this->saldos());
        $this->mover('entry', 1, 999)->assertStatus(422)->assertJsonValidationErrors('warehouse_id');
    }

    public function test_el_semaforo_usa_el_total_y_la_bodega_vacia_queda_agotada(): void
    {
        $this->trasladar(50, 1, $this->norte)->assertJsonPath('inventory.status', 'disponible');
        $this->assertSame(['agotado', 'disponible'], array_column(end($this->eventos)['saldos'], 'estado'));

        $this->mover('exit', 47, $this->norte)->assertJsonPath('inventory.status', 'stock_bajo');
        $this->assertSame(['agotado', 'stock_bajo'], array_column(end($this->eventos)['saldos'], 'estado'));
    }

    public function test_compras_entra_y_sale_por_la_bodega_principal(): void
    {
        $this->trasladar(45, 1, $this->norte);
        $operar = fn ($concepto, $cantidad) => $this->postJson('/api/inventory/operations', [
            'operation_id' => (string) Str::uuid(), 'concept' => $concepto, 'reference' => 'OC-1', 'items' => [['product_id' => 1, 'quantity' => $cantidad]],
        ]);

        $operar('supplier_return', 10)->assertStatus(422)->assertJsonPath('available', 5);
        $operar('purchase_receipt', 10)->assertCreated();
        $operar('supplier_return', 10)->assertCreated();
        $this->assertSame([5, 45], $this->saldos());
    }

    public function test_administrar_bodegas(): void
    {
        $this->postJson('/api/warehouses', ['name' => 'Norte'])->assertStatus(422)->assertJsonPath('errors.name.0', 'Ya existe una bodega con ese nombre.');
        $this->putJson("/api/warehouses/$this->norte", ['name' => 'Norte', 'location' => 'Calle 2'])->assertOk()->assertJsonPath('data.location', 'Calle 2');
        $this->getJson('/api/warehouses')->assertJsonPath('data.0.main', true)->assertJsonPath('data.0.units', 50)->assertJsonPath('data.0.products_count', 1);
        $this->deleteJson('/api/warehouses/1')->assertStatus(409);
        $this->putJson('/api/warehouses/1', ['active' => false])->assertStatus(409);

        $this->trasladar(20, 1, $this->norte);
        $this->getJson("/api/warehouses/$this->norte")->assertJsonPath('data.stocks.0.quantity', 20);
        $this->deleteJson("/api/warehouses/$this->norte")->assertStatus(409); // tiene unidades
        $this->trasladar(20, $this->norte, 1)->assertOk();
        $this->deleteJson("/api/warehouses/$this->norte")->assertOk()->assertJsonPath('data.active', false);

        $this->trasladar(1, 1, $this->norte)->assertStatus(422); // inactiva
        $this->assertSame([$this->norte], array_column($this->getJson('/api/warehouses?active=0')->json('data'), 'id'));
        $this->putJson("/api/warehouses/$this->norte", ['active' => true])->assertOk();
        $this->getJson('/api/warehouses/999')->assertNotFound();
        $this->putJson('/api/warehouses/999', ['name' => 'X'])->assertNotFound();
    }

    public function test_la_migracion_lleva_el_stock_existente_a_la_principal(): void
    {
        $migracion = require database_path('migrations/2026_12_11_230000_use_warehouses_for_stock.php');
        $this->mover('exit', 8);
        $migracion->down();
        DB::table('warehouses')->delete();
        $migracion->up();

        $this->assertSame('Bodega principal', DB::table('warehouses')->value('name'));
        $this->assertSame([42, 0], $this->saldos());
        $this->assertSame(1, StockMovement::where('type', 'exit')->sole()->warehouse_id);
    }

    public function test_el_stock_inicial_queda_en_el_kardex(): void
    {
        $this->postJson('/api/inventory', ['product_id' => 2, 'quantity' => 30])->assertCreated()->assertJsonPath('data.quantity', 30);

        $m = StockMovement::where('product_id', 2)->sole();
        $this->assertSame(['entry', 0, 30, 'Stock inicial', 7, 1], [$m->type, $m->previous_stock, $m->new_stock, $m->description, $m->user_id, $m->warehouse_id]);
        $this->assertSame(['entrada', 30, 0, 30], array_map(fn ($k) => $this->eventos[0][$k], ['tipo', 'cantidad', 'cantidad_anterior', 'cantidad_nueva']));

        // Sin unidades no hay nada que mover
        $this->postJson('/api/inventory', ['product_id' => 3, 'quantity' => 0])->assertCreated()->assertJsonPath('data.status', 'agotado');
        $this->assertFalse(StockMovement::where('product_id', 3)->exists());
    }
}
