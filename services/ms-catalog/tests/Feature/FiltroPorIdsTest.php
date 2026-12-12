<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiltroPorIdsTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtra_por_una_lista_de_ids(): void
    {
        $categoria = Category::create(['name' => 'Papel']);
        $ids = [];
        foreach (['A', 'B', 'C'] as $c) {
            $ids[$c] = Product::create([
                'code' => $c, 'name' => "Producto $c", 'category_id' => $categoria->id, 'unit' => 'und', 'price' => 1,
            ])->id;
        }

        $codigos = fn (string $q) => array_column($this->getJson("/api/products?$q")->assertOk()->json('data'), 'code');

        $this->assertSame(['A', 'C'], $codigos("ids={$ids['A']},{$ids['C']}"));
        $this->assertSame(['C'], $codigos("ids={$ids['A']},{$ids['C']}&q=producto c"));
        $this->assertSame([], $codigos('ids='));
        $this->assertSame(['A', 'B', 'C'], $codigos(''));
    }
}
