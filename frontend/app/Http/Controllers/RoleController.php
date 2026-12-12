<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Throwable;

/** Administracion de roles (RF07). Solo el rol Administrator; el gateway tambien lo exige. */
class RoleController extends Controller
{
    public function index(ApiService $api)
    {
        try {
            $r = $api->get('roles', session('api_token'));
        } catch (Throwable $e) {
            return view('roles.index', ['apiError' => true]);
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        return view('roles.index', [
            'apiError' => ! $r->successful(),
            'roles' => $r->successful() ? ($r->json() ?? []) : [],
        ]);
    }

    public function store(Request $request, ApiService $api)
    {
        $datos = $this->validar($request);

        try {
            $r = $api->post('roles', $datos, session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible crear el rol.');
        }

        return redirect()->route('roles.index')->with('exito', 'Rol creado correctamente.');
    }

    public function edit(int $id, ApiService $api)
    {
        try {
            $r = $api->get("roles/{$id}", session('api_token'));
        } catch (Throwable $e) {
            return redirect()->route('roles.index')->with('error', 'No fue posible conectar con el API Gateway.');
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        if (! $r->successful()) {
            return redirect()->route('roles.index')->with('error', 'El rol no existe o no se pudo consultar.');
        }

        return view('roles.edit', ['rol' => $r->json()]);
    }

    public function update(int $id, Request $request, ApiService $api)
    {
        $datos = $this->validar($request);

        try {
            $r = $api->put("roles/{$id}", $datos, session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible actualizar el rol.');
        }

        return redirect()->route('roles.index')->with('exito', 'Rol actualizado correctamente.');
    }

    public function destroy(int $id, ApiService $api)
    {
        try {
            $r = $api->delete("roles/{$id}", session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible eliminar el rol.');
        }

        return redirect()->route('roles.index')->with('exito', 'Rol eliminado.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'required' => 'Este campo es obligatorio.',
            'max' => 'Es demasiado largo (máximo :max).',
        ]);
    }
}
