<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Roles (RF07). El API Gateway decide los permisos por el nombre del rol. */
class RoleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Role::withCount('users')->orderBy('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $role = Role::create($this->validar($request));

        return response()->json($role->loadCount('users'), 201);
    }

    public function show(Role $role): JsonResponse
    {
        return response()->json($role->loadCount('users'));
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $data = $this->validar($request, $role);

        if ($role->is_system && isset($data['name']) && $data['name'] !== $role->name) {
            return response()->json([
                'message' => "El rol {$role->name} es del sistema: no se puede renombrar, porque sus permisos dependen del nombre.",
            ], 422);
        }

        $role->update($data);

        return response()->json($role->loadCount('users'));
    }

    public function destroy(Role $role): JsonResponse
    {
        if ($role->is_system) {
            return response()->json(['message' => "El rol {$role->name} es del sistema y no se puede eliminar."], 409);
        }

        if ($role->users()->exists()) {
            return response()->json(['message' => 'Hay usuarios con este rol. Asígnales otro antes de eliminarlo.'], 409);
        }

        $role->delete();

        return response()->json(['message' => 'Rol eliminado']);
    }

    private function validar(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [$role ? 'sometimes' : 'required', 'required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role)],
            'description' => ['nullable', 'string', 'max:255'],
        ], ['name.unique' => 'Ya existe un rol con ese nombre.']);
    }
}
