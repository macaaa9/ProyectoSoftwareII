<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Throwable;

/** Proveedores de ms-purchase (RF03): listado y alta. */
class ProveedorController extends Controller
{
    public function index(Request $request, ApiService $api)
    {
        $consulta = http_build_query(['per_page' => 50, 'page' => max(1, (int) $request->query('page', 1))]);

        try {
            $r = $api->get('suppliers?' . $consulta, session('api_token'));
        } catch (Throwable $e) {
            return view('proveedores.index', ['apiError' => true]);
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        return view('proveedores.index', [
            'apiError' => ! $r->successful(),
            'proveedores' => $r->json('data') ?? [],
            'total' => $r->json('total') ?? 0,
            'pagina' => $r->json('current_page') ?? 1,
            'paginas' => $r->json('last_page') ?? 1,
        ]);
    }

    public function store(Request $request, ApiService $api)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['required', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ], [
            'required' => 'Este campo es obligatorio.',
            'email' => 'Escribe un correo válido.',
            'max' => 'Es demasiado largo (máximo :max).',
        ]);

        try {
            $r = $api->post('suppliers', $datos, session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible crear el proveedor.');
        }

        return redirect()->route('proveedores.index')->with('exito', 'Proveedor creado correctamente.');
    }
}
