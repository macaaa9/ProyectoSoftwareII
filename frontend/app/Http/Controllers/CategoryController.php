<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Throwable;

class CategoryController extends Controller
{
    /** Listado de categorias y formulario para crear una nueva. */
    public function index(ApiService $api)
    {
        try {
            $r = $api->get('categories', session('api_token'));
        } catch (Throwable $e) {
            return view('categories.index', ['apiError' => true]);
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        return view('categories.index', [
            'apiError' => ! $r->successful(),
            'categorias' => $r->successful() ? ($r->json() ?? []) : [],
        ]);
    }

    public function store(Request $request, ApiService $api)
    {
        $request->validate($this->reglas(), $this->mensajes());

        try {
            $r = $api->post('categories', $this->datos($request), session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible crear la categoría.');
        }

        return redirect()->route('categories.index')->with('exito', 'Categoría creada correctamente.');
    }

    public function edit(int $id, ApiService $api)
    {
        $categorias = $this->listaCategorias($api);
        $categoria = collect($categorias)->firstWhere('id', $id);

        if (! $categoria) {
            return redirect()->route('categories.index')->with('error', 'La categoría no existe o no se pudo consultar.');
        }

        return view('categories.edit', ['categoria' => $categoria, 'categorias' => $categorias, 'excluidas' => $this->ramaDe($id, $categorias)]);
    }

    public function update(int $id, Request $request, ApiService $api)
    {
        $request->validate($this->reglas(), $this->mensajes());

        try {
            $r = $api->put("categories/{$id}", $this->datos($request), session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible actualizar la categoría.');
        }

        return redirect()->route('categories.index')->with('exito', 'Categoría actualizada correctamente.');
    }

    public function destroy(int $id, ApiService $api)
    {
        try {
            $r = $api->delete("categories/{$id}", session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible eliminar la categoría.');
        }

        return redirect()->route('categories.index')->with('exito', 'Categoría eliminada.');
    }

    /** La categoría y todas las que dependen de ella: ninguna puede ser su padre. */
    private function ramaDe(int $id, array $categorias): array
    {
        $rama = [$id];
        for ($i = 0; $i < count($rama); $i++) {
            foreach ($categorias as $c) {
                if ((int) ($c['parent_id'] ?? 0) === $rama[$i] && ! in_array((int) $c['id'], $rama, true)) {
                    $rama[] = (int) $c['id'];
                }
            }
        }

        return $rama;
    }

    private function reglas(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer'],
        ];
    }

    private function datos(Request $request): array
    {
        return [
            'name' => trim((string) $request->input('name')),
            'parent_id' => $request->filled('parent_id') ? (int) $request->input('parent_id') : null,
        ];
    }

    private function mensajes(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'integer' => 'Valor no válido.',
            'max' => 'Es demasiado largo (máximo :max).',
        ];
    }
}
