<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Proveedor asociado a un producto (RF01, RF03, RF12). ms-purchase se simula. */
class ProveedorDeUnProductoTest extends TestCase
{
    use RefreshDatabase;

    private bool $comprasResponde = true;

    private int $consultas = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.rabbitmq.enabled' => false]);
        Http::preventStrayRequests();
        // Proveedores 1 y 2 activos, 3 inactivo; los demás no existen
        Http::fake(['*/api/suppliers/*' => function ($peticion) {
            $this->consultas++;
            if (! $this->comprasResponde) {
                throw new ConnectionException('sin respuesta');
            }

            return match ((int) basename($peticion->url())) {
                1, 2 => Http::response(['active' => true]),
                3 => Http::response(['active' => false]),
                default => Http::response([], 404),
            };
        }]);
    }

    private function crear(string $codigo, ?int $proveedor)
    {
        $categoria = Category::firstOrCreate(['name' => 'Papel']);

        return $this->postJson('/api/products', [
            'code' => $codigo, 'name' => $codigo, 'category_id' => $categoria->id, 'unit' => 'und', 'price' => 1, 'supplier_id' => $proveedor,
        ]);
    }

    public function test_el_proveedor_debe_existir_y_estar_activo(): void
    {
        $this->crear('A', 1)->assertCreated()->assertJsonPath('supplier_id', 1);
        $this->crear('B', 3)->assertStatus(422)->assertJsonValidationErrors('supplier_id');
        $this->crear('C', 9999)->assertStatus(422)->assertJsonValidationErrors('supplier_id');
        $this->assertSame(1, Product::count());
    }

    public function test_sin_proveedor_no_se_consulta_a_compras(): void
    {
        $this->comprasResponde = false;
        $this->crear('A', null)->assertCreated();
        $this->assertSame(0, $this->consultas);

        $this->crear('B', 1)->assertStatus(503);
        $this->assertSame(1, Product::count());
    }

    public function test_editar_solo_valida_el_proveedor_si_cambia(): void
    {
        $id = $this->crear('A', 1)->json('id');
        Product::whereKey($id)->update(['supplier_id' => 3]); // su proveedor quedó inactivo después

        $this->putJson("/api/products/$id", ['name' => 'Otro', 'supplier_id' => 3])->assertOk();
        $this->putJson("/api/products/$id", ['supplier_id' => 9999])->assertStatus(422);
        $this->putJson("/api/products/$id", ['supplier_id' => 2])->assertOk()->assertJsonPath('supplier_id', 2);
        $this->putJson("/api/products/$id", ['supplier_id' => null])->assertOk()->assertJsonPath('supplier_id', null);
    }

    public function test_filtrar_por_proveedor(): void
    {
        $this->crear('A', 1);
        $this->crear('B', 2);
        $this->crear('C', 1);

        $this->assertSame(['A', 'C'], array_column($this->getJson('/api/products?supplier_id=1')->json('data'), 'code'));
    }
}
