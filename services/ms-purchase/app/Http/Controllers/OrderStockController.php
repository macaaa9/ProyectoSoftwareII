<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseReceipt;
use App\Models\SupplierReturn;
use App\Services\InventoryClient;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Recepción de mercancía (RF06) y devoluciones a proveedor (RF13).
 *
 * El stock vive en ms-inventory, así que cada operación tiene dos pasos: se guarda como pendiente y
 * luego se confirma con ms-inventory. Si ms-inventory no responde, queda pendiente y se reintenta con el
 * mismo operation_id, que ms-inventory aplica una sola vez.
 */
class OrderStockController extends Controller
{
    public function __construct(private InventoryClient $inventory)
    {
    }

    // POST /api/purchase-orders/{id}/receipts  {items: [{product_id, quantity}], note?}
    public function receive(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $receipt = $this->crear($purchaseOrder, function (PurchaseOrder $order) use ($data, $request) {
            if (! $order->canReceive()) {
                $this->rechazar('items', 'Solo se puede recibir mercancía de una orden enviada.');
            }

            $items = $order->items->keyBy('product_id');
            foreach ($data['items'] as $i => $recibido) {
                $item = $items->get($recibido['product_id']);
                if (! $item) {
                    $this->rechazar("items.$i.product_id", "El producto {$recibido['product_id']} no está en la orden.");
                }
                if ($recibido['quantity'] > $item->pending_quantity) {
                    $this->rechazar("items.$i.quantity", "Solo faltan {$item->pending_quantity} unidades por recibir.");
                }
            }

            return PurchaseReceipt::create([
                'purchase_order_id' => $order->id,
                'items' => array_map(fn ($x) => ['product_id' => (int) $x['product_id'], 'quantity' => (int) $x['quantity']], $data['items']),
                'note' => $data['note'] ?? null,
                'user_id' => $this->usuario($request),
                'status' => PurchaseOrder::PENDING,
                'operation_id' => (string) Str::uuid(),
            ]);
        });

        return $this->responder($purchaseOrder, $receipt);
    }

    // POST /api/purchase-orders/{id}/returns  {product_id, quantity, reason}
    public function returnToSupplier(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $return = $this->crear($purchaseOrder, function (PurchaseOrder $order) use ($data, $request) {
            $item = $order->items->firstWhere('product_id', $data['product_id']);
            if (! $item) {
                $this->rechazar('product_id', 'El producto no está en la orden.');
            }

            $disponible = $item->received_quantity
                - (int) $order->returns->where('product_id', $item->product_id)->sum('quantity');
            if ($data['quantity'] > $disponible) {
                $this->rechazar('quantity', "Solo se pueden devolver $disponible unidades: las recibidas menos las ya devueltas.");
            }

            return SupplierReturn::create($data + [
                'purchase_order_id' => $order->id,
                'user_id' => $this->usuario($request),
                'status' => PurchaseOrder::PENDING,
                'operation_id' => (string) Str::uuid(),
            ]);
        });

        return $this->responder($purchaseOrder, $return);
    }

    // POST /api/purchase-orders/{id}/confirm-pending: reintenta la operación que quedó sin respuesta
    public function confirmPending(PurchaseOrder $purchaseOrder): JsonResponse
    {
        $operation = $purchaseOrder->pendingOperation();

        if (! $operation) {
            return response()->json($purchaseOrder->detail());
        }

        return $this->responder($purchaseOrder, $operation, 200);
    }

    private function crear(PurchaseOrder $purchaseOrder, callable $crear): PurchaseReceipt|SupplierReturn
    {
        return DB::transaction(function () use ($purchaseOrder, $crear) {
            $order = PurchaseOrder::lockForUpdate()->findOrFail($purchaseOrder->id);

            if ($order->pendingOperation()) {
                throw new HttpResponseException(response()->json([
                    'message' => 'La orden tiene una operación pendiente de confirmar. Reinténtala antes de registrar otra.',
                ], 409));
            }

            return $crear($order);
        });
    }

    private function responder(PurchaseOrder $purchaseOrder, PurchaseReceipt|SupplierReturn $operation, int $exito = 201): JsonResponse
    {
        [$resultado, $mensaje] = $this->confirmar($operation);

        return match ($resultado) {
            InventoryClient::APLICADA => response()->json($purchaseOrder->fresh()->detail(), $exito),
            InventoryClient::RECHAZADA => response()->json(['message' => $mensaje ?? 'Inventario rechazó la operación.'], 422),
            default => response()->json([
                'message' => 'Inventario no respondió. La operación quedó pendiente: reinténtala desde la orden.',
                'pending' => true,
            ], 503),
        };
    }

    // La orden queda bloqueada mientras se confirma: dos reintentos simultáneos van uno detrás del otro
    private function confirmar(PurchaseReceipt|SupplierReturn $operation): array
    {
        return DB::transaction(function () use ($operation) {
            $order = PurchaseOrder::lockForUpdate()->findOrFail($operation->purchase_order_id);
            $operation = $operation->newQuery()->lockForUpdate()->find($operation->id);

            if (! $operation) {
                return [InventoryClient::RECHAZADA, null];
            }
            if ($operation->status !== PurchaseOrder::PENDING) {
                return [InventoryClient::APLICADA, null];
            }

            $resultado = $this->inventory->apply($operation->inventoryPayload(), $operation->user_id);

            if ($resultado[0] === InventoryClient::RECHAZADA) {
                $operation->delete();
            }

            if ($resultado[0] === InventoryClient::APLICADA) {
                $operation->update(['status' => 'completed']);

                if ($operation instanceof PurchaseReceipt) {
                    foreach ($operation->items as $recibido) {
                        $order->items()->where('product_id', $recibido['product_id'])
                            ->increment('received_quantity', $recibido['quantity']);
                    }

                    $faltan = $order->items()->whereColumn('received_quantity', '<', 'quantity')->exists();
                    $order->update(['status' => $faltan ? PurchaseOrder::PARTIALLY_RECEIVED : PurchaseOrder::RECEIVED]);
                }
            }

            return $resultado;
        });
    }

    private function usuario(Request $request): ?int
    {
        $id = $request->header('X-User-Id');

        return is_numeric($id) ? (int) $id : null;
    }

    private function rechazar(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
