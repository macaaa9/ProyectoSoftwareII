<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Proveedores (RF03). Sus productos están en ms-catalog: cada producto guarda su supplier_id. */
class SupplierController extends Controller
{
    private const MENSAJES = ['tax_id.unique' => 'Ya existe un proveedor con ese NIT.'];

    public function index(Request $request): JsonResponse
    {
        $query = Supplier::query();

        if ($search = $request->query('q')) {
            $query->where(function ($where) use ($search) {
                $where->where('name', 'like', "%{$search}%")
                      ->orWhere('tax_id', 'like', "%{$search}%");
            });
        }

        // Only active suppliers unless "active" is sent
        $query->where('active', $request->has('active') ? $request->boolean('active') : true);

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        return response()->json($query->orderBy('name')->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['required', 'string', 'max:30', 'unique:suppliers,tax_id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ], self::MENSAJES);

        return response()->json(Supplier::create($data), 201);
    }

    public function show(Supplier $supplier): JsonResponse
    {
        return response()->json($supplier);
    }

    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'tax_id' => ['sometimes', 'required', 'string', 'max:30', 'unique:suppliers,tax_id,'.$supplier->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ], self::MENSAJES);

        $supplier->update($data);

        return response()->json($supplier);
    }

    // DELETE does not erase the row: it deactivates the supplier
    public function destroy(Supplier $supplier): JsonResponse
    {
        $supplier->update(['active' => false]);

        return response()->json(['message' => 'Supplier deactivated']);
    }
}
