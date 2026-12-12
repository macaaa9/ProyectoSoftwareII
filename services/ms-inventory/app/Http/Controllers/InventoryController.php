<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Services\EventPublisher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function __construct(private EventPublisher $events)
    {
    }

    private const TIPOS_EVENTO = [
        'entry' => 'entrada',
        'exit' => 'salida',
        'adjustment' => 'ajuste',
        // Las devoluciones no son ventas: ms-reportes no las cuenta en la rotación
        StockMovement::RECEPCION => 'recepcion_mercancia',
        StockMovement::DEVOLUCION_CLIENTE => 'devolucion_cliente',
        StockMovement::DEVOLUCION_PROVEEDOR => 'devolucion_proveedor',
    ];

    // Mínimo que asigna la base de datos cuando no se indica uno
    private const MINIMO_POR_DEFECTO = 5;

    // El máximo es opcional, pero si existe debe superar al mínimo (RF16)
    private function validarMaximo(?int $maximo, int $minimo): void
    {
        if ($maximo !== null && $maximo <= $minimo) {
            throw ValidationException::withMessages([
                'maximum_stock' => "El stock máximo debe ser mayor que el mínimo ($minimo).",
            ]);
        }
    }

    // Evento asíncrono: saldo actual de un producto (lo consume ms-reportes)
    private function publicarEstado(InventoryItem $item): void
    {
        $this->events->publish('inventario.estado_stock.cambiado', 'EstadoStockCambiado', [
            'producto_id' => $item->product_id,
            'bodega_id' => config('services.rabbitmq.bodega_id'),
            'cantidad' => $item->quantity,
            'estado' => $item->status,
        ]);
    }

    // Consultar el inventario. Filtros opcionales: ?status=agotado y ?product_ids=1,2,3
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(InventoryItem::ESTADOS)],
            'product_ids' => ['nullable', 'string', 'regex:/^\d+(,\d+)*$/'],
        ]);

        $query = InventoryItem::query();

        if ($status = $request->query('status')) {
            $query->conEstado($status);
        }

        if ($ids = $request->query('product_ids')) {
            $query->whereIn('product_id', explode(',', $ids));
        }

        $inventory = $query->orderBy('id', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $inventory
        ]);
    }

    // Consultar inventario de un producto
    public function show($productId)
    {
        $item = InventoryItem::where('product_id', $productId)->first();

        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Producto no encontrado en inventario'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $item
        ]);
    }

    // Registrar un producto en inventario
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|min:1|unique:inventory_items,product_id',
            'sku' => 'nullable|string|max:255|unique:inventory_items,sku',
            'quantity' => 'required|integer|min:0',
            'minimum_stock' => 'nullable|integer|min:0',
            'maximum_stock' => 'nullable|integer|min:1',
            'location' => 'nullable|string|max:255',
        ]);

        $validated['minimum_stock'] ??= self::MINIMO_POR_DEFECTO;
        $this->validarMaximo(isset($validated['maximum_stock']) ? (int) $validated['maximum_stock'] : null, (int) $validated['minimum_stock']);

        $item = InventoryItem::create($validated)->fresh();

        $this->publicarEstado($item);

        return response()->json([
            'success' => true,
            'message' => 'Producto registrado en inventario',
            'data' => $item
        ], 201);
    }

    // Actualizar información del inventario
    public function update(Request $request, $productId)
    {
        $item = InventoryItem::where('product_id', $productId)->first();

        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Producto no encontrado'
            ], 404);
        }

        $validated = $request->validate([
            'sku' => 'sometimes|nullable|string|max:255|unique:inventory_items,sku,' . $item->id,
            'minimum_stock' => 'sometimes|integer|min:0',
            'maximum_stock' => 'sometimes|nullable|integer|min:1',
            'location' => 'sometimes|nullable|string|max:255',
        ]);

        // Se valida el resultado final: puede cambiar solo uno de los dos valores
        $item->fill($validated);
        $this->validarMaximo($item->maximum_stock, $item->minimum_stock);

        $item->save();

        // El mínimo puede cambiar el estado (disponible / stock_bajo)
        $this->publicarEstado($item->fresh());

        return response()->json([
            'success' => true,
            'message' => 'Inventario actualizado',
            'data' => $item
        ]);
    }

    // Consultar productos con stock bajo
    public function lowStock()
    {
        $items = InventoryItem::porReponer()->get();

        return response()->json([
            'success' => true,
            'data' => $items
        ]);
    }

    // Productos en amarillo o rojo con su cantidad sugerida (RF20). Primero los agotados y luego los más escasos.
    public function replenishment()
    {
        $items = InventoryItem::porReponer()
            ->orderByRaw('CASE WHEN quantity <= 0 THEN 0 ELSE 1 END')
            ->orderByRaw('quantity * 1.0 / NULLIF(minimum_stock, 0)')
            ->orderBy('product_id')
            ->get();

        return response()->json([
            'success' => true,
            'summary' => [
                'products' => $items->count(),
                'out_of_stock' => $items->where('status', InventoryItem::AGOTADO)->count(),
                'low_stock' => $items->where('status', InventoryItem::STOCK_BAJO)->count(),
                'without_maximum' => $items->whereNull('maximum_stock')->count(),
                'suggested_units' => (int) $items->sum('suggested_quantity'),
            ],
            'data' => $items,
        ]);
    }

    // Consultar disponibilidad para una compra
    public function checkAvailability(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|min:1',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $results = [];

        foreach ($validated['items'] as $requestedItem) {
            $inventory = InventoryItem::where(
                'product_id',
                $requestedItem['product_id']
            )->first();

            $available = $inventory &&
                $inventory->quantity >= $requestedItem['quantity'];

            $results[] = [
                'product_id' => $requestedItem['product_id'],
                'requested_quantity' => $requestedItem['quantity'],
                'available_quantity' => $inventory?->quantity ?? 0,
                'available' => $available,
            ];
        }

        return response()->json([
            'success' => true,
            'all_available' => collect($results)->every(
                fn ($item) => $item['available']
            ),
            'data' => $results
        ]);
    }

    // Registrar entradas, salidas, ajustes y devoluciones de clientes (RF04, RF13)
    public function moveStock(Request $request, $productId)
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['entry', 'exit', 'adjustment', StockMovement::DEVOLUCION_CLIENTE])],
            // En un ajuste es el stock final, que puede ser cero
            'quantity' => ['required', 'integer', $request->input('type') === 'adjustment' ? 'min:0' : 'min:1'],
            // Una devolución siempre debe decir por qué
            'description' => 'nullable|required_if:type,'.StockMovement::DEVOLUCION_CLIENTE.'|string|max:255',
            'reference_id' => 'nullable|integer',
            'reference' => 'nullable|string|max:100',
        ], ['description.required_if' => 'Indica el motivo de la devolución.']);

        return DB::transaction(function () use ($request, $validated, $productId) {
            $item = InventoryItem::where('product_id', $productId)->lockForUpdate()->first();

            if (!$item) {
                return response()->json([
                    'success' => false,
                    'message' => 'Producto no encontrado en inventario'
                ], 404);
            }

            $devolucion = $validated['type'] === StockMovement::DEVOLUCION_CLIENTE;
            $tipo = $devolucion ? 'entry' : $validated['type'];

            if ($tipo === 'exit' && $item->quantity < $validated['quantity']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stock insuficiente',
                    'available' => $item->quantity
                ], 422);
            }

            $movement = $this->registrarMovimiento($item, $tipo, (int) $validated['quantity'], [
                'concept' => $devolucion ? StockMovement::DEVOLUCION_CLIENTE : null,
                'description' => $validated['description'] ?? null,
                'reference_id' => $validated['reference_id'] ?? null,
                'reference' => $validated['reference'] ?? null,
                'user_id' => $this->usuario($request),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Movimiento registrado correctamente',
                'inventory' => $item->fresh(),
                'movement' => $movement
            ]);
        });
    }

    /**
     * Recepción de mercancía o devolución a proveedor (RF06, RF13), pedida por ms-purchase.
     *
     * Se aplican todos los productos o ninguno. Es idempotente por operation_id: si ms-purchase no
     * recibió la respuesta y reintenta, se devuelve lo ya aplicado sin mover el stock otra vez.
     */
    public function applyOperation(Request $request)
    {
        $validated = $request->validate([
            'operation_id' => 'required|uuid',
            'concept' => ['required', Rule::in([StockMovement::RECEPCION, StockMovement::DEVOLUCION_PROVEEDOR])],
            'reference' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|min:1|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:1000000',
        ]);

        $recepcion = $validated['concept'] === StockMovement::RECEPCION;
        // Siempre en el mismo orden, para que dos operaciones simultáneas no se bloqueen entre sí
        $cantidades = collect($validated['items'])->pluck('quantity', 'product_id')->sortKeys();

        return DB::transaction(function () use ($request, $validated, $recepcion, $cantidades) {
            if ($recepcion) {
                // La primera compra de un producto lo da de alta en inventario
                foreach ($cantidades->keys() as $id) {
                    InventoryItem::firstOrCreate(['product_id' => $id], ['quantity' => 0, 'minimum_stock' => self::MINIMO_POR_DEFECTO]);
                }
            }

            $items = InventoryItem::whereIn('product_id', $cantidades->keys())
                ->orderBy('product_id')->lockForUpdate()->get()->keyBy('product_id');

            $previos = StockMovement::where('operation_id', $validated['operation_id'])->lockForUpdate()->get();
            if ($previos->isNotEmpty()) {
                return response()->json(['success' => true, 'repeated' => true, 'data' => $previos]);
            }

            if (! $recepcion) {
                foreach ($cantidades as $id => $cantidad) {
                    $hay = $items->get($id)?->quantity ?? 0;
                    if ($hay < $cantidad) {
                        return response()->json([
                            'success' => false,
                            'message' => "Stock insuficiente para devolver: hay $hay unidades disponibles.",
                            'product_id' => $id,
                            'available' => $hay,
                        ], 422);
                    }
                }
            }

            $movimientos = $cantidades->map(fn ($cantidad, $id) => $this->registrarMovimiento(
                $items[$id], $recepcion ? 'entry' : 'exit', (int) $cantidad, [
                    'concept' => $validated['concept'],
                    'description' => $validated['description'] ?? null,
                    'reference' => $validated['reference'],
                    'user_id' => $this->usuario($request),
                    'operation_id' => $validated['operation_id'],
                ]
            ))->values();

            return response()->json(['success' => true, 'repeated' => false, 'data' => $movimientos], 201);
        });
    }

    // El gateway fija X-User-Id a partir del JWT
    private function usuario(Request $request): ?int
    {
        $id = $request->header('X-User-Id');

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * Cambia el saldo y guarda el movimiento. Debe llamarse dentro de una transacción, con el item
     * bloqueado y el stock ya validado. En un ajuste, $cantidad es el stock final.
     */
    private function registrarMovimiento(InventoryItem $item, string $tipo, int $cantidad, array $datos): StockMovement
    {
        $anterior = $item->quantity;
        $nuevo = match ($tipo) {
            'entry' => $anterior + $cantidad,
            'exit' => $anterior - $cantidad,
            'adjustment' => $cantidad,
        };

        $item->update(['quantity' => $nuevo]);

        $movement = StockMovement::create($datos + [
            'product_id' => $item->product_id,
            'type' => $tipo,
            'quantity' => $cantidad,
            'previous_stock' => $anterior,
            'new_stock' => $nuevo,
        ]);

        // Evento asíncrono hacia ms-auditoria y ms-reportes, solo si la transacción confirma
        $estado = $item->status;
        DB::afterCommit(function () use ($movement, $estado) {
            $this->events->publish('inventario.movimiento.registrado', 'MovimientoRegistrado', [
                'movimiento_id' => $movement->id,
                'producto_id' => $movement->product_id,
                'bodega_id' => config('services.rabbitmq.bodega_id'),
                'tipo' => self::TIPOS_EVENTO[$movement->concept ?? $movement->type],
                // En ajustes, quantity es el stock final: se envía la diferencia real
                'cantidad' => $movement->type === 'adjustment'
                    ? abs($movement->new_stock - $movement->previous_stock)
                    : $movement->quantity,
                'cantidad_anterior' => $movement->previous_stock,
                'cantidad_nueva' => $movement->new_stock,
                'estado' => $estado,
                'motivo' => $movement->description,
                'referencia' => $movement->reference
                    ?? ($movement->reference_id ? 'REF-'.$movement->reference_id : null),
                'usuario_id' => $movement->user_id,
            ]);
        });

        return $movement;
    }
}
