<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Stock mínimo y máximo, semáforo y reposición (RF15, RF16, RF17, RF19, RF20). */
class StockMaximoYReposicionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.rabbitmq.enabled' => false]);
    }

    private function item(int $producto, int $cantidad, int $minimo = 10, ?int $maximo = 100): InventoryItem
    {
        return InventoryItem::create([
            'product_id' => $producto, 'quantity' => $cantidad, 'minimum_stock' => $minimo, 'maximum_stock' => $maximo,
        ]);
    }

    public static function limites(): array
    {
        return [
            'sobre el máximo' => [120, 100, 'disponible', null],
            'justo sobre el mínimo' => [11, 100, 'disponible', null],
            'igual al mínimo' => [10, 100, 'stock_bajo', 90],
            'una unidad' => [1, 100, 'stock_bajo', 99],
            'agotado' => [0, 100, 'agotado', 100],
            'agotado sin máximo' => [0, null, 'agotado', null],
        ];
    }

    #[DataProvider('limites')]
    public function test_estado_y_sugerencia(int $cantidad, ?int $maximo, string $estado, ?int $sugerido): void
    {
        $this->item(1, $cantidad, 10, $maximo);

        $this->getJson('/api/inventory/1')->assertOk()
            ->assertJsonPath('data.status', $estado)
            ->assertJsonPath('data.suggested_quantity', $sugerido);

        // El filtro SQL aplica la misma regla
        foreach (InventoryItem::ESTADOS as $e) {
            $this->getJson("/api/inventory?status=$e")->assertOk()->assertJsonCount($e === $estado ? 1 : 0, 'data');
        }
    }

    public function test_el_maximo_se_guarda_y_debe_superar_al_minimo(): void
    {
        $this->postJson('/api/inventory', ['product_id' => 1, 'quantity' => 5, 'minimum_stock' => 10, 'maximum_stock' => 100])
            ->assertCreated()->assertJsonPath('data.maximum_stock', 100);

        $this->postJson('/api/inventory', ['product_id' => 2, 'quantity' => 5, 'minimum_stock' => 10, 'maximum_stock' => 10])
            ->assertStatus(422)->assertJsonValidationErrors('maximum_stock');
        // Sin mínimo se aplica 5
        $this->postJson('/api/inventory', ['product_id' => 2, 'quantity' => 5, 'maximum_stock' => 5])->assertStatus(422);
        $this->assertDatabaseMissing('inventory_items', ['product_id' => 2]);

        // Cambiar solo uno de los dos también se valida
        $this->putJson('/api/inventory/1', ['minimum_stock' => 100])->assertStatus(422);
        $this->putJson('/api/inventory/1', ['maximum_stock' => 8])->assertStatus(422);
        $this->assertDatabaseHas('inventory_items', ['product_id' => 1, 'minimum_stock' => 10, 'maximum_stock' => 100]);

        $this->putJson('/api/inventory/1', ['maximum_stock' => null])->assertOk()->assertJsonPath('data.maximum_stock', null);
    }

    public function test_la_sugerencia_cambia_con_cada_movimiento(): void
    {
        $this->item(1, 12);

        $mover = fn ($tipo, $n) => $this->postJson('/api/inventory/1/movements', ['type' => $tipo, 'quantity' => $n])->assertOk();

        $mover('exit', 4)->assertJsonPath('inventory.status', 'stock_bajo')->assertJsonPath('inventory.suggested_quantity', 92);
        $mover('exit', 8)->assertJsonPath('inventory.status', 'agotado')->assertJsonPath('inventory.suggested_quantity', 100);
        $mover('entry', 100)->assertJsonPath('inventory.status', 'disponible')->assertJsonPath('inventory.suggested_quantity', null);
    }

    public function test_listado_de_reposicion(): void
    {
        $this->item(1, 50);
        $this->item(2, 8);
        $this->item(3, 0);
        $this->item(4, 2);
        $this->item(5, 0, 10, null);
        $this->item(6, 0, 0, 20);

        $r = $this->getJson('/api/inventory/replenishment')->assertOk()->assertJsonPath('summary', [
            'products' => 5, 'out_of_stock' => 3, 'low_stock' => 2, 'without_maximum' => 1, 'suggested_units' => 92 + 100 + 98 + 20,
        ]);

        $ids = array_column($r->json('data'), 'product_id');
        $this->assertEqualsCanonicalizing([3, 5, 6], array_slice($ids, 0, 3), 'Primero los agotados');
        $this->assertSame([4, 2], array_slice($ids, 3), 'Luego el más escaso');
    }

    public function test_filtros_del_inventario(): void
    {
        $this->item(1, 50);
        $this->item(2, 8);
        $this->item(3, 0);

        $this->getJson('/api/inventory')->assertJsonCount(3, 'data');
        $this->getJson('/api/inventory?product_ids=1,3')->assertJsonCount(2, 'data');
        $this->getJson('/api/inventory?status=rojo')->assertStatus(422);
        $this->getJson('/api/inventory?product_ids=1,x')->assertStatus(422);
    }
}
