<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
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
        StockMovement::TRASLADO => 'traslado',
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

    // Evento asíncrono: saldo actual de un producto en cada bodega (lo consume ms-reportes)
    private function publicarEstado(InventoryItem $item): void
    {
        foreach ($this->saldos($item) as $saldo) {
            $this->events->publish('inventario.estado_stock.cambiado', 'EstadoStockCambiado', ['producto_id' => $item->product_id] + $saldo);
        }
    }

    /**
     * Saldo del producto en cada bodega, para los eventos. Se envían todas: un movimiento en una
     * bodega puede cambiar el semáforo del producto, que depende del total.
     */
    private function saldos(InventoryItem $item): array
    {
        $this->stockEn($item, Warehouse::principal());

        return $item->stocks()->get()->map(fn (Stock $s) => [
            'bodega_id' => $s->warehouse_id,
            'cantidad' => $s->quantity,
            'estado' => $s->quantity > 0 ? $item->status : InventoryItem::AGOTADO,
        ])->all();
    }

    // Saldo en una bodega. Si el producto aún no tiene reparto, todo su stock está en la principal
    private function stockEn(InventoryItem $item, int $bodegaId): Stock
    {
        if (! $item->stocks()->exists()) {
            $item->stocks()->create(['warehouse_id' => Warehouse::principal(), 'quantity' => $item->quantity]);
        }

        return $item->stocks()->firstOrCreate(['warehouse_id' => $bodegaId], ['quantity' => 0]);
    }

    // Bodega activa, bloqueada para que nadie la desactive antes de terminar. Sin id: la principal
    private function bodega(?int $id, string $campo = 'warehouse_id'): Warehouse
    {
        $bodega = Warehouse::sharedLock()->find($id ?? Warehouse::principal());

        if (! $bodega?->active) {
            throw ValidationException::withMessages([$campo => 'La bodega no existe o está inactiva.']);
        }

        return $bodega;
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
            'data' => $item->toArray() + ['warehouses' => $item->stocks()->with('warehouse')->get()->map(fn (Stock $s) => [
                'warehouse_id' => $s->warehouse_id,
                'name' => $s->warehouse->name,
                'quantity' => $s->quantity,
            ])]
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

        $item = DB::transaction(function () use ($request, $validated) {
            // El stock inicial entra como un movimiento más, para que quede en el kardex (RF10)
            $item = InventoryItem::create(['quantity' => 0] + $validated)->fresh();

            if ($validated['quantity'] > 0) {
                $this->registrarMovimiento($item, 'entry', (int) $validated['quantity'], [
                    'description' => 'Stock inicial',
                    'user_id' => $this->usuario($request),
                ], $this->bodega(null));
            }

            return $item->fresh();
        });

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
            // Sin bodega: la principal. Un ajuste fija el stock de esa bodega
            'warehouse_id' => 'nullable|integer',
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

            $bodega = $this->bodega($validated['warehouse_id'] ?? null);
            $hay = $this->stockEn($item, $bodega->id)->quantity;

            if ($tipo === 'exit' && $hay < $validated['quantity']) {
                return $this->sinStock($bodega, $hay);
            }

            $movement = $this->registrarMovimiento($item, $tipo, (int) $validated['quantity'], [
                'concept' => $devolucion ? StockMovement::DEVOLUCION_CLIENTE : null,
                'description' => $validated['description'] ?? null,
                'reference_id' => $validated['reference_id'] ?? null,
                'reference' => $validated['reference'] ?? null,
                'user_id' => $this->usuario($request),
            ], $bodega);

            return response()->json([
                'success' => true,
                'message' => 'Movimiento registrado correctamente',
                'inventory' => $item->fresh(),
                'movement' => $movement
            ]);
        });
    }

    // Pasar unidades de una bodega a otra (RF04, RF05). El total del producto no cambia
    public function transfer(Request $request, $productId)
    {
        $validated = $request->validate([
            'from_warehouse_id' => 'required|integer',
            'to_warehouse_id' => 'required|integer|different:from_warehouse_id',
            'quantity' => 'required|integer|min:1',
            'description' => 'nullable|string|max:255',
            'reference' => 'nullable|string|max:100',
        ], ['to_warehouse_id.different' => 'La bodega de destino debe ser distinta a la de origen.']);

        return DB::transaction(function () use ($request, $validated, $productId) {
            // Bloquear el producto basta: todo cambio de su stock, en cualquier bodega, pasa por aquí
            $item = InventoryItem::where('product_id', $productId)->lockForUpdate()->first();

            if (! $item) {
                return response()->json(['success' => false, 'message' => 'Producto no encontrado en inventario'], 404);
            }

            $origen = $this->bodega((int) $validated['from_warehouse_id'], 'from_warehouse_id');
            $destino = $this->bodega((int) $validated['to_warehouse_id'], 'to_warehouse_id');
            $cantidad = (int) $validated['quantity'];
            $saldoOrigen = $this->stockEn($item, $origen->id);

            if ($saldoOrigen->quantity < $cantidad) {
                return $this->sinStock($origen, $saldoOrigen->quantity);
            }

            $saldoOrigen->decrement('quantity', $cantidad);
            $this->stockEn($item, $destino->id)->increment('quantity', $cantidad);

            $movement = StockMovement::create([
                'product_id' => $item->product_id,
                'warehouse_id' => $origen->id,
                'destination_warehouse_id' => $destino->id,
                'type' => StockMovement::TRASLADO,
                'quantity' => $cantidad,
                'previous_stock' => $item->quantity,
                'new_stock' => $item->quantity,
                'description' => $validated['description'] ?? null,
                'reference' => $validated['reference'] ?? null,
                'user_id' => $this->usuario($request),
            ]);
            $this->publicarMovimiento($movement, $item, "{$origen->name} → {$destino->name}");

            return response()->json([
                'success' => true,
                'message' => 'Traslado registrado correctamente',
                'inventory' => $item->fresh(),
                'movement' => $movement,
            ]);
        });
    }

    private function sinStock(Warehouse $bodega, int $hay)
    {
        return response()->json([
            'success' => false,
            'message' => "Stock insuficiente en {$bodega->name}: hay $hay unidades.",
            'available' => $hay,
        ], 422);
    }

    /**
     * Recepción de mercancía o devolución a proveedor (RF06, RF13), pedida por ms-purchase.
     *
     * Se aplican todos los productos o ninguno. Es idempotente por operation_id: si ms-purchase no
     * recibió la respuesta y reintenta, se devuelve lo ya aplicado sin mover el stock otra vez.
     * Entra y sale siempre por la bodega principal.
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

            $bodega = $this->bodega(null);

            if (! $recepcion) {
                foreach ($cantidades as $id => $cantidad) {
                    $hay = $items->has($id) ? $this->stockEn($items[$id], $bodega->id)->quantity : 0;
                    if ($hay < $cantidad) {
                        return response()->json([
                            'success' => false,
                            'message' => "Stock insuficiente para devolver: hay $hay unidades disponibles en {$bodega->name}.",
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
                ], $bodega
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
     * bloqueado y el stock ya validado. En un ajuste, $cantidad es el stock final de la bodega.
     */
    private function registrarMovimiento(InventoryItem $item, string $tipo, int $cantidad, array $datos, Warehouse $bodega): StockMovement
    {
        $saldo = $this->stockEn($item, $bodega->id);
        $diferencia = match ($tipo) {
            'entry' => $cantidad,
            'exit' => -$cantidad,
            'adjustment' => $cantidad - $saldo->quantity,
        };

        $anterior = $item->quantity;
        $nuevo = $anterior + $diferencia;
        $saldo->update(['quantity' => $saldo->quantity + $diferencia]);
        $item->update(['quantity' => $nuevo]);

        $movement = StockMovement::create($datos + [
            'product_id' => $item->product_id,
            'warehouse_id' => $bodega->id,
            'type' => $tipo,
            'quantity' => $cantidad,
            'previous_stock' => $anterior,
            'new_stock' => $nuevo,
        ]);

        $this->publicarMovimiento($movement, $item, $bodega->main ? null : $bodega->name);

        return $movement;
    }

    /**
     * Evento asíncrono hacia ms-auditoria y ms-reportes, solo si la transacción confirma.
     * $lugar se añade al motivo: es como la bodega queda escrita en la auditoría.
     */
    private function publicarMovimiento(StockMovement $movement, InventoryItem $item, ?string $lugar): void
    {
        $estado = $item->status;
        $saldos = $this->saldos($item);
        $motivo = implode(' · ', array_filter([$lugar, $movement->description])) ?: null;

        DB::afterCommit(function () use ($movement, $estado, $saldos, $motivo) {
            $this->events->publish('inventario.movimiento.registrado', 'MovimientoRegistrado', [
                'movimiento_id' => $movement->id,
                'producto_id' => $movement->product_id,
                'bodega_id' => $movement->warehouse_id,
                'bodega_destino_id' => $movement->destination_warehouse_id,
                'saldos' => $saldos,
                'tipo' => self::TIPOS_EVENTO[$movement->concept ?? $movement->type],
                // En ajustes, quantity es el stock final: se envía la diferencia real
                'cantidad' => $movement->type === 'adjustment'
                    ? abs($movement->new_stock - $movement->previous_stock)
                    : $movement->quantity,
                'cantidad_anterior' => $movement->previous_stock,
                'cantidad_nueva' => $movement->new_stock,
                'estado' => $estado,
                'motivo' => $motivo,
                'referencia' => $movement->reference
                    ?? ($movement->reference_id ? 'REF-'.$movement->reference_id : null),
                'usuario_id' => $movement->user_id,
            ]);
        });
    }
}

