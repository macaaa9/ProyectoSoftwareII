<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Throwable;

/**
 * Administracion de usuarios (RF07). Solo el rol Administrator; el gateway tambien lo exige.
 */
class UserController extends Controller
{
    public function index(ApiService $api)
    {
        $token = session('api_token');

        try {
            $r = $api->get('users', $token);
        } catch (Throwable $e) {
            return view('users.index', ['apiError' => true]);
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        return view('users.index', [
            'apiError' => ! $r->successful(),
            'usuarios' => $r->successful() ? ($r->json('data') ?? []) : [],
            'yoId' => (int) session('user.id'),
        ]);
    }

    public function create(ApiService $api)
    {
        return view('users.create', ['roles' => $this->roles($api)]);
    }

    public function store(Request $request, ApiService $api)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'integer'],
        ], $this->mensajes());

        $datos = [
            'name' => trim((string) $request->input('name')),
            'email' => trim((string) $request->input('email')),
            'password' => (string) $request->input('password'),
            'role_id' => (int) $request->input('role_id'),
        ];

        try {
            $r = $api->post('users', $datos, session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible crear el usuario.');
        }

        return redirect()->route('users.index')->with('exito', 'Usuario creado. Ya puede iniciar sesión con su correo y contraseña.');
    }

    public function edit(int $id, ApiService $api)
    {
        try {
            $r = $api->get("users/{$id}", session('api_token'));
        } catch (Throwable $e) {
            return redirect()->route('users.index')->with('error', 'No fue posible conectar con el API Gateway.');
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        if (! $r->successful()) {
            return redirect()->route('users.index')->with('error', 'El usuario no existe o no se pudo consultar.');
        }

        return view('users.edit', ['usuario' => $r->json('data'), 'roles' => $this->roles($api), 'yoId' => (int) session('user.id')]);
    }

    public function update(int $id, Request $request, ApiService $api)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'integer'],
        ], $this->mensajes());

        // Un administrador no puede quitarse a si mismo el rol: se quedaria sin acceso a esta seccion.
        if ($id === (int) session('user.id') && (int) $request->input('role_id') !== (int) $request->input('rol_actual')) {
            return back()->withInput()->withErrors(['role_id' => 'No puedes cambiar tu propio rol.']);
        }

        $datos = [
            'name' => trim((string) $request->input('name')),
            'email' => trim((string) $request->input('email')),
            'role_id' => (int) $request->input('role_id'),
        ];

        // La propia se cambia en "Cambiar contraseña", que pide la actual
        if ($request->filled('password') && $id !== (int) session('user.id')) {
            $datos['password'] = (string) $request->input('password');
        }

        try {
            $r = $api->put("users/{$id}", $datos, session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->falloUsuario($r, 'No fue posible actualizar el usuario.');
        }

        // Si edito su propio nombre, se refleja de inmediato en el menu.
        if ($id === (int) session('user.id')) {
            session(['user.name' => $datos['name'], 'user.email' => $datos['email']]);
        }

        return redirect()->route('users.index')->with('exito', 'Usuario actualizado correctamente.');
    }

    /** Activa o inactiva la cuenta. Un usuario inactivo no puede iniciar sesion, pero conserva su historial. */
    public function updateStatus(int $id, Request $request, ApiService $api)
    {
        $activo = $request->boolean('active');

        if (! $activo && $id === (int) session('user.id')) {
            return redirect()->route('users.index')->with('error', 'No puedes inactivar tu propio usuario.');
        }

        try {
            $r = $api->put("users/{$id}", ['active' => $activo], session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->falloUsuario($r, 'No fue posible cambiar el estado del usuario.');
        }

        return redirect()->route('users.index')->with('exito', $activo ? 'Usuario activado. Ya puede iniciar sesión.' : 'Usuario inactivado. Ya no puede iniciar sesión.');
    }

    public function destroy(int $id, ApiService $api)
    {
        if ($id === (int) session('user.id')) {
            return redirect()->route('users.index')->with('error', 'No puedes eliminar tu propio usuario.');
        }

        try {
            $r = $api->delete("users/{$id}", session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->falloUsuario($r, 'No fue posible eliminar el usuario.');
        }

        return redirect()->route('users.index')->with('exito', 'Usuario eliminado.');
    }

    /** "user" es un rechazo sobre la cuenta completa (p. ej. es el ultimo administrador), no sobre un campo. */
    private function falloUsuario(Response $r, string $porDefecto)
    {
        return $r->json('errors.user')
            ? back()->withInput()->with('error', $r->json('errors.user.0'))
            : $this->fallo($r, $porDefecto);
    }

    private function roles(ApiService $api): array
    {
        try {
            $r = $api->get('roles', session('api_token'));

            return $r->successful() ? ($r->json() ?? []) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private function mensajes(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'email' => 'Ingresa un correo válido.',
            'min' => 'Debe tener al menos :min caracteres.',
            'max' => 'Es demasiado largo (máximo :max).',
            'confirmed' => 'La confirmación no coincide.',
            'integer' => 'Valor no válido.',
        ];
    }
}
