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
