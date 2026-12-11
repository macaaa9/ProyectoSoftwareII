<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\Response;
use Illuminate\Http\RedirectResponse;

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
}
