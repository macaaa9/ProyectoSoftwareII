<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Services\EventPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Un conteo físico puede dar cero (RF04, RF19). */
class AjusteACeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_ajuste_puede_dejar_el_stock_en_cero(): void
    {
        $evento = null;
        $this->mock(EventPublisher::class)->shouldReceive('publish')->once()
            ->andReturnUsing(function ($ruta, $tipo, $datos) use (&$evento) {
                $evento = $datos;

                return true;
            });
        InventoryItem::create(['product_id' => 1, 'quantity' => 7, 'minimum_stock' => 2]);

        $this->postJson('/api/inventory/1/movements', ['type' => 'adjustment', 'quantity' => 0, 'description' => 'Conteo'])
            ->assertOk()->assertJsonPath('inventory.quantity', 0)->assertJsonPath('inventory.status', 'agotado');
        $this->assertSame([7, 7, 0, 'agotado'], [$evento['cantidad'], $evento['cantidad_anterior'], $evento['cantidad_nueva'], $evento['estado']]);
    }

    public function test_los_demas_movimientos_siguen_exigiendo_al_menos_una_unidad(): void
    {
        InventoryItem::create(['product_id' => 1, 'quantity' => 7]);

        foreach (['entry', 'exit', 'customer_return'] as $tipo) {
            $this->postJson('/api/inventory/1/movements', ['type' => $tipo, 'quantity' => 0, 'description' => 'x'])
                ->assertStatus(422)->assertJsonValidationErrors('quantity');
        }
        $this->postJson('/api/inventory/1/movements', ['type' => 'adjustment', 'quantity' => -1])->assertStatus(422);
        $this->assertSame(0, StockMovement::count());
    }
}
