<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Categorías y subcategorías (RF02). */
class CategoriasTest extends TestCase
{
    use RefreshDatabase;

    private function categoria(string $nombre, ?Category $padre = null): Category
    {
        return Category::create(['name' => $nombre, 'parent_id' => $padre?->id]);
    }

    public function test_consultar_una_categoria_con_sus_subcategorias(): void
    {
        $papel = $this->categoria('Papel');
        $this->categoria('Cuadernos', $papel);

        $this->getJson("/api/categories/{$papel->id}")->assertOk()
            ->assertJsonPath('children.0.name', 'Cuadernos')->assertJsonPath('products_count', 0);
        $this->getJson('/api/categories/999')->assertNotFound();
    }

    public function test_solo_se_elimina_una_categoria_vacia(): void
    {
        $papel = $this->categoria('Papel');
        $cuadernos = $this->categoria('Cuadernos', $papel);
        $producto = Product::create([
            'code' => 'A', 'name' => 'A', 'category_id' => $cuadernos->id, 'unit' => 'und', 'price' => 1, 'active' => false,
        ]);

        $this->deleteJson("/api/categories/{$papel->id}")->assertStatus(409);     // tiene una subcategoría
        $this->deleteJson("/api/categories/{$cuadernos->id}")->assertStatus(409); // tiene un producto inactivo

        $producto->delete();
        $this->deleteJson("/api/categories/{$cuadernos->id}")->assertOk();
        $this->deleteJson("/api/categories/{$papel->id}")->assertOk();
        $this->assertSame(0, Category::count());
        $this->deleteJson("/api/categories/{$papel->id}")->assertNotFound();
    }

    public function test_no_se_pueden_formar_ciclos(): void
    {
        $abuela = $this->categoria('Abuela');
        $madre = $this->categoria('Madre', $abuela);
        $hija = $this->categoria('Hija', $madre);
        $otra = $this->categoria('Otra');

        foreach ([$abuela, $madre, $hija] as $padre) {
            $this->putJson("/api/categories/{$abuela->id}", ['parent_id' => $padre->id])
                ->assertStatus(422)->assertJsonValidationErrors('parent_id');
        }

        $this->putJson("/api/categories/{$hija->id}", ['parent_id' => $abuela->id])->assertOk();
        $this->putJson("/api/categories/{$abuela->id}", ['parent_id' => $otra->id])->assertOk();
        $this->putJson("/api/categories/{$abuela->id}", ['parent_id' => null])->assertOk()->assertJsonPath('parent_id', null);
    }

    public function test_un_ciclo_que_ya_existia_no_bloquea_el_servicio_y_se_puede_deshacer(): void
    {
        $a = $this->categoria('A');
        $b = $this->categoria('B', $a);
        $a->update(['parent_id' => $b->id]);
        $c = $this->categoria('C');

        $this->putJson("/api/categories/{$c->id}", ['parent_id' => $a->id])->assertOk();
        $this->putJson("/api/categories/{$a->id}", ['parent_id' => null])->assertOk();
    }
}
