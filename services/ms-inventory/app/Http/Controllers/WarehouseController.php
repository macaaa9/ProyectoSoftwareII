<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Bodegas (RF05). */
class WarehouseController extends Controller
{
    private const MENSAJES = ['name.unique' => 'Ya existe una bodega con ese nombre.'];

    // GET /api/warehouses?active=
    public function index(Request $request): JsonResponse
    {
        $bodegas = $this->conTotales()
            ->when($request->filled('active'), fn ($q) => $q->where('active', $request->boolean('active')))
            ->orderBy('id')->get();

        return response()->json(['success' => true, 'data' => $bodegas]);
    }

    // Una bodega con las unidades de cada producto
    public function show(int $id): JsonResponse
    {
        $bodega = $this->conTotales()->with(['stocks' => fn ($q) => $q->where('quantity', '>', 0)->orderBy('product_id')])->find($id);

        return $bodega ? response()->json(['success' => true, 'data' => $bodega]) : $this->noExiste();
    }

    public function store(Request $request): JsonResponse
    {
        $bodega = Warehouse::create($request->validate([
            'name' => 'required|string|max:255|unique:warehouses,name',
            'location' => 'nullable|string|max:255',
        ], self::MENSAJES));

        return response()->json([
            'success' => true, 'message' => 'Bodega creada', 'data' => $this->conTotales()->find($bodega->id),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $datos = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('warehouses', 'name')->ignore($id)],
            'location' => 'sometimes|nullable|string|max:255',
            'active' => 'sometimes|boolean',
        ], self::MENSAJES);

        return $this->guardar($id, $datos, 'Bodega actualizada');
    }

    // Se desactiva, no se borra: sus movimientos la siguen citando
    public function destroy(int $id): JsonResponse
    {
        return $this->guardar($id, ['active' => false], 'Bodega desactivada');
    }

    private function guardar(int $id, array $datos, string $mensaje): JsonResponse
    {
        return DB::transaction(function () use ($id, $datos, $mensaje) {
            // Bloqueada: no puede recibir stock mientras se desactiva
            $bodega = Warehouse::lockForUpdate()->find($id);
            if (! $bodega) {
                return $this->noExiste();
            }

            if ($bodega->active && ! ($datos['active'] ?? true)) {
                if ($bodega->main) {
                    return response()->json(['success' => false, 'message' => 'La bodega principal no se puede desactivar.'], 409);
                }
                if ($unidades = (int) $bodega->stocks()->sum('quantity')) {
                    return response()->json([
                        'success' => false, 'message' => "La bodega tiene $unidades unidades. Trasládalas antes de desactivarla.",
                    ], 409);
                }
            }

            $bodega->update($datos);

            return response()->json(['success' => true, 'message' => $mensaje, 'data' => $this->conTotales()->find($id)]);
        });
    }

    private function conTotales()
    {
        return Warehouse::query()
            ->withCount(['stocks as products_count' => fn ($q) => $q->where('quantity', '>', 0)])
            ->withSum('stocks as units', 'quantity');
    }

    private function noExiste(): JsonResponse
    {
        return response()->json(['success' => false, 'message' => 'Bodega no encontrada'], 404);
    }
}
