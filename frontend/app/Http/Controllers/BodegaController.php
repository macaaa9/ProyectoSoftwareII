<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Throwable;

/** Bodegas de ms-inventory (RF05). */
class BodegaController extends Controller
{
    public function index(ApiService $api)
    {
        try {
            $r = $api->get('warehouses', session('api_token'));
        } catch (Throwable $e) {
            return view('bodegas.index', ['apiError' => true]);
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        return view('bodegas.index', ['apiError' => ! $r->successful(), 'bodegas' => $r->json('data') ?? []]);
    }

    public function show(int $id, ApiService $api)
    {
        return $this->consultar($id, $api, function ($bodega) use ($api) {
            $ids = array_column($bodega['stocks'] ?? [], 'product_id');
            // Un producto inactivo puede conservar unidades
            $productos = ($this->productosPorId($api, $ids) ?? []) + ($this->productosPorId($api, $ids, false) ?? []);

            return view('bodegas.show', compact('bodega', 'productos'));
        });
    }

    public function edit(int $id, ApiService $api)
    {
        return $this->consultar($id, $api, fn ($bodega) => view('bodegas.edit', compact('bodega')));
    }

    public function store(Request $request, ApiService $api)
    {
        return $this->enviar(fn () => $api->post('warehouses', $this->datos($request), session('api_token')),
            'Bodega creada. Ya puedes trasladarle productos.', route('bodegas.index'));
    }

    public function update(int $id, Request $request, ApiService $api)
    {
        return $this->enviar(fn () => $api->put("warehouses/{$id}", $this->datos($request), session('api_token')),
            'Bodega actualizada.', route('bodegas.show', $id));
    }

    /** Solo se puede desactivar vacía; si no, ms-inventory explica por qué. */
    public function destroy(int $id, ApiService $api)
    {
        return $this->enviar(fn () => $api->delete("warehouses/{$id}", session('api_token')), 'Bodega desactivada.');
    }

    public function activate(int $id, ApiService $api)
    {
        return $this->enviar(fn () => $api->put("warehouses/{$id}", ['active' => true], session('api_token')), 'Bodega reactivada.');
    }

    // ------------------------------------------------------------------

    private function datos(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
        ], ['required' => 'Este campo es obligatorio.', 'max' => 'Es demasiado largo (máximo :max).']);
    }

    private function consultar(int $id, ApiService $api, callable $vista)
    {
        try {
            $r = $api->get("warehouses/{$id}", session('api_token'));
        } catch (Throwable $e) {
            return redirect()->route('bodegas.index')->with('error', 'No fue posible conectar con el API Gateway.');
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        return $r->successful() ? $vista($r->json('data'))
            : redirect()->route('bodegas.index')->with('error', 'La bodega no existe o no se pudo consultar.');
    }

    private function enviar(callable $peticion, string $exito, ?string $destino = null)
    {
        try {
            $r = $peticion();
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r);
        }

        return ($destino ? redirect()->to($destino) : back())->with('exito', $exito);
    }
}
