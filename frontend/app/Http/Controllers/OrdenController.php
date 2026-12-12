<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Throwable;

/** Órdenes de compra (RF06): crear, enviar, recibir mercancía y devolver al proveedor (RF13). */
class OrdenController extends Controller
{
    public const ESTADOS = [
        'pending' => 'Borrador', 'sent' => 'Enviada', 'partially_received' => 'Recibida en parte',
        'received' => 'Recibida', 'cancelled' => 'Cancelada',
    ];

    private const MENSAJES = [
        'required' => 'Este campo es obligatorio.',
        'integer' => 'Debe ser un número entero.',
        'numeric' => 'Debe ser un número.',
        'min' => 'El valor no puede ser menor que :min.',
        'max' => 'Es demasiado largo (máximo :max).',
        'in' => 'Valor no válido.',
    ];

    public function index(Request $request, ApiService $api)
    {
        $estado = $request->query('estado');
        $estado = isset(self::ESTADOS[$estado]) ? $estado : null;
        $consulta = http_build_query(array_filter([
            'status' => $estado, 'per_page' => 25, 'page' => max(1, (int) $request->query('page', 1)),
        ]));

        try {
            $r = $api->get('purchase-orders?' . $consulta, session('api_token'));
        } catch (Throwable $e) {
            return view('ordenes.index', ['apiError' => true, 'estado' => $estado]);
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        return view('ordenes.index', [
            'apiError' => ! $r->successful(),
            'estado' => $estado,
            'ordenes' => $r->json('data') ?? [],
            'total' => $r->json('total') ?? 0,
            'pagina' => $r->json('current_page') ?? 1,
            'paginas' => $r->json('last_page') ?? 1,
        ]);
    }

    /** Formulario. Con ?reponer=1 propone los productos por reponer y su cantidad sugerida (RF20). */
    public function create(Request $request, ApiService $api)
    {
        $token = session('api_token');
        $lineas = [];

        try {
            $prov = $api->get('suppliers?per_page=100', $token);
            if ($this->tokenRechazado($prov)) {
                return $this->volverAlLogin();
            }

            $productos = [];
            $pagina = 1;
            do {
                $r = $api->get('products?' . http_build_query(['active' => 1, 'per_page' => 100, 'page' => $pagina]), $token);
                if (! $prov->successful() || ! $r->successful()) {
                    return redirect()->route('ordenes.index')->with('error', 'No fue posible consultar los proveedores o los productos.');
                }
                foreach ($r->json('data') ?? [] as $p) {
                    $productos[$p['id']] = $p['code'] . ' · ' . $p['name'];
                }
            } while ($pagina++ < (int) $r->json('last_page'));

            if ($request->boolean('reponer')) {
                $rep = $api->get('inventory/replenishment', $token);
                foreach ($rep->json('data') ?? [] as $i) {
                    if (isset($productos[$i['product_id']]) && $i['suggested_quantity']) {
                        $lineas[] = ['product_id' => $i['product_id'], 'quantity' => $i['suggested_quantity']];
                    }
                }
            }
        } catch (Throwable $e) {
            return redirect()->route('ordenes.index')->with('error', 'No fue posible conectar con el API Gateway.');
        }

        asort($productos);

        return view('ordenes.create', [
            'proveedores' => array_column($prov->json('data') ?? [], 'name', 'id'),
            'productos' => $productos,
            'lineas' => $lineas ?: [[]],
        ]);
    }

    public function store(Request $request, ApiService $api)
    {
        $this->quitarFilasVacias($request, 'product_id');
        $datos = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'items' => ['required', 'array'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ], [
            'items.required' => 'Agrega al menos un producto.',
            'items.*.product_id.distinct' => 'Hay un producto repetido: déjalo en una sola línea.',
        ] + self::MENSAJES);

        return $this->enviar(
            fn () => $api->post('purchase-orders', $datos, session('api_token')),
            fn (Response $r) => [$r->json('id'), 'Orden creada. Envíala cuando hagas el pedido al proveedor.'],
        );
    }

    public function show(int $id, ApiService $api)
    {
        $token = session('api_token');

        try {
            $r = $api->get("purchase-orders/{$id}", $token);
            if ($this->tokenRechazado($r)) {
                return $this->volverAlLogin();
            }
            if (! $r->successful()) {
                return redirect()->route('ordenes.index')->with('error', 'La orden no existe o no se pudo consultar.');
            }
        } catch (Throwable $e) {
            return redirect()->route('ordenes.index')->with('error', 'No fue posible conectar con el API Gateway.');
        }

        $orden = $r->json();
        $ids = array_column($orden['items'], 'product_id');

        return view('ordenes.show', [
            'orden' => $orden,
            // Si el catálogo no responde, la orden se muestra igual con el id de cada producto
            'productos' => ($this->productosPorId($api, $ids) ?? []) + ($this->productosPorId($api, $ids, false) ?? []),
        ]);
    }

    public function updateStatus(int $id, Request $request, ApiService $api)
    {
        $datos = $request->validate(['status' => ['required', 'in:sent,cancelled']], self::MENSAJES);

        return $this->enviar(
            fn () => $api->patch("purchase-orders/{$id}/status", $datos, session('api_token')),
            fn () => [$id, $datos['status'] === 'sent' ? 'Orden enviada. Ya puedes registrar la mercancía que llegue.' : 'Orden cancelada.'],
        );
    }

    public function receive(int $id, Request $request, ApiService $api)
    {
        $this->quitarFilasVacias($request, 'quantity');
        $datos = $request->validate([
            'items' => ['required', 'array'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['items.required' => 'Indica cuántas unidades llegaron de al menos un producto.'] + self::MENSAJES);

        return $this->enviar(
            fn () => $api->post("purchase-orders/{$id}/receipts", $datos, session('api_token')),
            fn () => [$id, 'Mercancía recibida. El stock ya está actualizado.'],
        );
    }

    public function returnToSupplier(int $id, Request $request, ApiService $api)
    {
        $datos = $request->validateWithBag('devolucion', [
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ], self::MENSAJES);

        return $this->enviar(
            fn () => $api->post("purchase-orders/{$id}/returns", $datos, session('api_token')),
            fn () => [$id, 'Devolución registrada. El stock ya está actualizado.'],
            'devolucion',
        );
    }

    public function confirmPending(int $id, ApiService $api)
    {
        return $this->enviar(
            fn () => $api->post("purchase-orders/{$id}/confirm-pending", [], session('api_token')),
            fn () => [$id, 'Operación confirmada. El stock ya está actualizado.'],
        );
    }

    /** Ejecuta la escritura y vuelve a la orden con el resultado. $exito devuelve [id de la orden, mensaje]. */
    private function enviar(callable $peticion, callable $exito, string $errores = 'default')
    {
        try {
            $r = $peticion();
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if ($r->status() === 422) {
            // Los errores por línea (items.0.quantity) se muestran juntos, arriba del formulario
            $mensajes = array_merge(...array_values($r->json('errors') ?? [])) ?: [$r->json('message') ?? 'No fue posible completar la operación.'];

            return back()->withInput()->withErrors(['general' => $mensajes], $errores);
        }

        if (! $r->successful()) {
            return $this->fallo($r);
        }

        [$id, $mensaje] = $exito($r);

        return redirect()->route('ordenes.show', $id)->with('exito', $mensaje);
    }

    private function quitarFilasVacias(Request $request, string $campo): void
    {
        $items = $request->input('items');
        $request->merge(['items' => array_values(array_filter(
            is_array($items) ? $items : [],
            fn ($i) => is_array($i) && ($i[$campo] ?? '') !== '' && $i[$campo] !== null,
        ))]);
    }
}
