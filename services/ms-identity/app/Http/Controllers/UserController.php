<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private const MENSAJES = ['email.unique' => 'Ya existe un usuario con ese correo.'];

    /**
     * Siempre debe quedar al menos un administrador activo: sin él nadie podría gestionar usuarios.
     * Se llama después de guardar, dentro de una transacción: si falla, se deshace el cambio.
     */
    private function exigirUnAdministradorActivo(): void
    {
        if (! $this->administradoresActivos()->exists()) {
            throw ValidationException::withMessages([
                'user' => 'Debe quedar al menos un administrador activo.',
            ]);
        }
    }

    private function administradoresActivos(): Builder
    {
        return User::where('active', true)->whereHas('role', fn ($q) => $q->where('name', Role::ADMINISTRADOR));
    }

    /** Ejecuta un cambio que puede dejar al sistema sin administradores. De a uno a la vez. */
    private function cambiar(callable $cambio): void
    {
        DB::transaction(function () use ($cambio) {
            // Bloquear el rol hace que dos cambios simultáneos se evalúen uno detrás del otro
            Role::where('name', Role::ADMINISTRADOR)->lockForUpdate()->first();
            $cambio();
            $this->exigirUnAdministradorActivo();
        });
    }

    /**
     * Display all users.
     */
    public function index()
    {
        $users = User::with('role')->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ], 200);
    }

    /**
     * Create a new user.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role_id' => 'required|exists:roles,id',
            'active' => 'sometimes|boolean',
        ], self::MENSAJES);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated)->fresh();

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => $user->load('role')
        ], 201);
    }

    /**
     * Display a specific user.
     */
    public function show(string $id)
    {
        $user = User::with('role')->find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $user
        ], 200);
    }

    /**
     * Update a user.
     */
    public function update(Request $request, string $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:users,email,' . $user->id,
            'password' => 'sometimes|required|string|min:8',
            'role_id' => 'sometimes|required|exists:roles,id',
            'active' => 'sometimes|required|boolean',
        ], self::MENSAJES);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $this->cambiar(fn () => $user->update($validated));

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $user->load('role')
        ], 200);
    }

    /**
     * Delete a user.
     */
    public function destroy(string $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        $this->cambiar(fn () => $user->delete());

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ], 200);
    }
}