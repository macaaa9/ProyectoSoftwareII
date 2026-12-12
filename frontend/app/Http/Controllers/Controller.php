<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;
use Throwable;

abstract class Controller
{
    /**
     * El gateway responde 401 cuando el JWT expiro (dura 1 hora) o no es valido.
     * En ese caso se cierra la sesion local y se vuelve al login.
     */
    protected function tokenRechazado(Response ...$respuestas): bool
    {
        foreach ($respuestas as $r) {
            if ($r->status() === 401) {
                return true;
            }
        }

        return false;
    }

    protected function volverAlLogin(): RedirectResponse
    {
        session()->forget(['api_token', 'user']);

        return redirect()->route('login')->withErrors([
            'email' => 'La sesión expiró. Inicie sesión de nuevo.',
        ]);
    }

    protected function esAdmin(): bool
    {
        return session('user.role') === 'Administrator';
    }

    /**
     * Respuesta cuando una escritura (POST/PUT/DELETE) fue rechazada por el API.
     * 422 => errores de validacion por campo; el resto => mensaje general.
     */
    protected function fallo(Response $r, string $porDefecto = 'No fue posible completar la operación.'): RedirectResponse
    {
        if ($r->status() === 401) {
            return $this->volverAlLogin();
        }

        if ($r->status() === 403) {
            return back()->withInput()->with('error', 'No tienes permisos para realizar esta acción.');
        }

        if ($r->status() === 422) {
            $errores = [];
            foreach (($r->json('errors') ?? []) as $campo => $mensajes) {
                $errores[$campo] = is_array($mensajes) ? ($mensajes[0] ?? '') : (string) $mensajes;
            }

            return back()->withInput()->withErrors($errores ?: ['general' => $r->json('message') ?? $porDefecto]);
        }

        return back()->withInput()->with('error', $r->json('message') ?? $porDefecto);
    }

    protected function sinConexion(): RedirectResponse
    {
        return back()->withInput()->with('error', 'No fue posible conectar con el API Gateway.');
    }

    /** Productos de ms-catalog (activos o inactivos) indexados por id; nulo si el servicio falla. */
    protected function productosPorId(ApiService $api, array $ids, bool $activos = true): ?array
    {
        $productos = [];

        try {
            foreach (array_chunk($ids, 100) as $lote) { // 100: limite por pagina de ms-catalog
                $r = $api->get('products?' . http_build_query(['ids' => implode(',', $lote), 'active' => (int) $activos, 'per_page' => 100]), session('api_token'));
                if (! $r->successful()) {
                    return null;
                }
                $productos += array_column($r->json('data') ?? [], null, 'id');
            }
        } catch (Throwable $e) {
            return null;
        }

        return $productos;
    }

    /**
     * Proveedores activos [id => nombre]; vacio si ms-purchase falla. $incluir: proveedor que debe
     * aparecer aunque este inactivo (el que ya tiene un producto).
     */
    protected function listaProveedores(ApiService $api, ?int $incluir = null): array
    {
        $proveedores = [];
        $pagina = 1;

        try {
            do {
                $r = $api->get('suppliers?' . http_build_query(['per_page' => 100, 'page' => $pagina]), session('api_token'));
                $proveedores += array_column($r->json('data') ?? [], 'name', 'id');
            } while ($r->successful() && $pagina++ < (int) $r->json('last_page'));

            if ($incluir && ! isset($proveedores[$incluir])) {
                $r = $api->get("suppliers/{$incluir}", session('api_token'));
                $proveedores[$incluir] = $r->successful() ? $r->json('name') . ' (inactivo)' : "Proveedor {$incluir}";
            }
        } catch (Throwable $e) {
            if ($incluir) {
                $proveedores += [$incluir => "Proveedor {$incluir}"];
            }
        }

        return $proveedores;
    }

    /** Bodegas [id => nombre], todas o solo las activas; vacio si ms-inventory falla. */
    protected function listaBodegas(ApiService $api, bool $soloActivas = false): array
    {
        try {
            $r = $api->get('warehouses' . ($soloActivas ? '?active=1' : ''), session('api_token'));

            return array_column($r->json('data') ?? [], 'name', 'id');
        } catch (Throwable $e) {
            return [];
        }
    }

    /** Categorias del catalogo; si el servicio falla devuelve una lista vacia. */
    protected function listaCategorias(ApiService $api): array
    {
        try {
            $r = $api->get('categories', session('api_token'));

            return $r->successful() ? ($r->json() ?? []) : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}
