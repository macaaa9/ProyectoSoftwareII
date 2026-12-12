<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Throwable;

/** Recuperacion y cambio de contrasena (RF08). */
class PasswordController extends Controller
{
    private const MENSAJES = [
        'required' => 'Este campo es obligatorio.',
        'email' => 'Ingresa un correo válido.',
        'min' => 'Debe tener al menos :min caracteres.',
        'max' => 'Es demasiado largo (máximo :max).',
        'confirmed' => 'La confirmación no coincide.',
        'different' => 'La contraseña nueva debe ser distinta de la actual.',
    ];

    public function request()
    {
        return view('auth.recuperar');
    }

    /** Pide el codigo. El mensaje es el mismo exista o no el correo. */
    public function send(Request $request, ApiService $api)
    {
        $datos = $request->validate(['email' => ['required', 'email']], self::MENSAJES);

        try {
            $r = $api->post('auth/forgot-password', $datos);
        } catch (Throwable $e) {
            return $this->sinRespuesta();
        }

        if (! $r->successful()) {
            return $this->sinRespuesta();
        }

        return redirect()->route('password.reset')->with('correo', $datos['email'])
            ->with('exito', 'Si el correo está registrado, recibirás un código en unos minutos. Vence en 30 minutos.');
    }

    public function reset()
    {
        return view('auth.codigo');
    }

    public function store(Request $request, ApiService $api)
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], self::MENSAJES);

        try {
            $r = $api->post('auth/reset-password', $datos);
        } catch (Throwable $e) {
            return $this->sinRespuesta();
        }

        if ($r->status() === 422) {
            return back()->withInput($request->only('email'))->withErrors(['code' => $r->json('message')]);
        }

        if (! $r->successful()) {
            return $this->sinRespuesta();
        }

        return redirect()->route('login')->withInput(['email' => $datos['email']])
            ->with('exito', 'Contraseña actualizada. Ya puedes iniciar sesión.');
    }

    public function edit()
    {
        return view('auth.cambiar');
    }

    /** Cambia la contrasena propia. El API cierra las demas sesiones y entrega un token nuevo para esta. */
    public function update(Request $request, ApiService $api)
    {
        $datos = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'different:current_password', 'confirmed'],
        ], self::MENSAJES);

        try {
            $r = $api->put('auth/password', $datos, session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible cambiar la contraseña.');
        }

        session(['api_token' => $r->json('access_token')]);

        return redirect()->route('password.edit')->with('exito', 'Contraseña actualizada. Se cerraron tus sesiones en otros equipos.');
    }

    private function sinRespuesta()
    {
        return back()->withInput(request()->only('email'))
            ->withErrors(['email' => 'No fue posible completar la solicitud. Inténtalo de nuevo en unos segundos.']);
    }
}
