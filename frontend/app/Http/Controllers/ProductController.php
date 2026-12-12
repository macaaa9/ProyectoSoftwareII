<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Throwable;

class ProductController extends Controller
{
    /**
     * Listado de productos de ms-catalog con busqueda por nombre o codigo (RF12),
     * filtro por categoria, proveedor y estado (activos / inactivos).
     */
    public function index(Request $request, ApiService $api)
    {
        $q = trim((string) $request->query('q', ''));
        $categoria = (int) $request->query('categoria', 0);
        $proveedor = (int) $request->query('proveedor', 0);
        $estado = $request->query('estado') === 'inactivos' ? 'inactivos' : 'activos';

        $semaforo = $request->query('semaforo');
        $semaforo = in_array($semaforo, ['disponible', 'stock_bajo', 'agotado'], true) ? $semaforo : null;

        $base = ['q' => $q, 'categoria' => $categoria, 'estado' => $estado, 'semaforo' => $semaforo,
            'proveedor' => $proveedor, 'categorias' => $this->listaCategorias($api),
            'proveedores' => $this->listaProveedores($api, $proveedor ?: null), 'inventario' => null];

        // El estado del stock lo conoce ms-inventory: se piden primero los productos que lo cumplen
        $ids = null;
        if ($semaforo) {
            $enEstado = $this->inventarioPorProducto($api, ['status' => $semaforo]);
            if ($enEstado === null) {
                return view('products.index', $base + ['apiError' => true]);
            }
            $ids = implode(',', array_keys($enEstado)) ?: '0'; // 0: ningun producto
        }

        $consulta = http_build_query(array_filter([
            'q' => $q,
            'category_id' => $categoria ?: null,
            'supplier_id' => $proveedor ?: null,
            'per_page' => 50,
            'page' => max(1, (int) $request->query('page', 1)),
        ]) + ['active' => $estado === 'activos' ? 1 : 0] + ($ids !== null ? ['ids' => $ids] : []));

        try {
            $response = $api->get('products?' . $consulta, session('api_token'));
        } catch (Throwable $e) {
            return view('products.index', $base + ['apiError' => true]);
        }

        if ($this->tokenRechazado($response)) {
            return $this->volverAlLogin();
        }

        $productos = $response->json('data') ?? [];
        $base['inventario'] = $productos
            ? $this->inventarioPorProducto($api, ['product_ids' => implode(',', array_column($productos, 'id'))])
            : [];

        return view('products.index', $base + [
            'apiError' => ! $response->successful(),
            'productos' => $productos,
            'pagina' => $response->json('current_page') ?? 1,
            'paginas' => $response->json('last_page') ?? 1,
            'total' => $response->json('total') ?? 0,
        ]);
    }

    public function create(ApiService $api)
    {
        return view('products.create', ['categorias' => $this->listaCategorias($api), 'proveedores' => $this->listaProveedores($api)]);
    }

    /**
     * Crea el producto en ms-catalog y, si se indico stock inicial, lo registra en ms-inventory
     * (sin registro de inventario el producto no aparece en existencias ni en el kardex).
     */
    public function store(Request $request, ApiService $api)
    {
        $request->validate($this->reglasProducto($request), $this->mensajes());
        $token = session('api_token');

        try {
            $r = $api->post('products', $this->datosProducto($request), $token);
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible crear el producto.');
        }

        $id = $r->json('id');
        $stock = $request->input('stock_inicial');

        if ($stock !== null && $stock !== '') {
            $datos = array_filter([
                'product_id' => $id,
                'quantity' => (int) $stock,
                'minimum_stock' => $request->input('stock_minimo'),
                'maximum_stock' => $request->input('stock_maximo'),
                'location' => trim((string) $request->input('ubicacion')),
            ], fn ($v) => $v !== null && $v !== '');

            try {
                $i = $api->post('inventory', $datos, $token);
            } catch (Throwable $e) {
                $i = null;
            }

            if (! $i || ! $i->successful()) {
                return redirect()->route('products.show', $id)->with(
                    'error',
                    'El producto se creó, pero no se pudo registrar en inventario: ' . ($i?->json('message') ?? 'servicio no disponible') . ' Puedes hacerlo desde esta ficha.'
                );
            }
        }

        return redirect()->route('products.show', $id)->with('exito', 'Producto creado correctamente.');
    }

    /**
     * Ficha del producto: datos del catalogo, saldo en inventario y ultimos movimientos.
     */
    public function show(int $id, ApiService $api)
    {
        $token = session('api_token');

        try {
            $producto = $api->get("products/{$id}", $token);
        } catch (Throwable $e) {
            return redirect()->route('products.index')->with('error', 'No fue posible conectar con el API Gateway.');
        }

        if ($this->tokenRechazado($producto)) {
            return $this->volverAlLogin();
        }

        if (! $producto->successful()) {
            return redirect()->route('products.index')->with('error', 'El producto no existe o no se pudo consultar.');
        }

        $inventario = null;
        $movimientos = [];
        $proveedor = null;

        try {
            if ($producto->json('supplier_id')) {
                $proveedor = $api->get('suppliers/' . $producto->json('supplier_id'), $token)->json('name');
            }

            $inv = $api->get("inventory/{$id}", $token);
            $inventario = $inv->successful() ? $inv->json('data') : null;

            if ($inventario) {
                $mov = $api->get("products/{$id}/movements", $token);
                $movimientos = $mov->successful() ? array_slice($mov->json('data.data') ?? [], 0, 8) : [];
            }
        } catch (Throwable $e) {
            // La ficha se muestra igual; solo faltan los datos de inventario.
        }

        return view('products.show', [
            'producto' => $producto->json(),
            'proveedor' => $proveedor,
            'inventario' => $inventario,
            'movimientos' => $movimientos,
            'bodegas' => $inventario ? $this->listaBodegas($api) : [],
            'bodegasActivas' => $inventario ? $this->listaBodegas($api, true) : [],
        ]);
    }

    public function edit(int $id, ApiService $api)
    {
        try {
            $r = $api->get("products/{$id}", session('api_token'));
        } catch (Throwable $e) {
            return redirect()->route('products.index')->with('error', 'No fue posible conectar con el API Gateway.');
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        if (! $r->successful()) {
            return redirect()->route('products.index')->with('error', 'El producto no existe o no se pudo consultar.');
        }

        return view('products.edit', [
            'producto' => $r->json(),
            'categorias' => $this->listaCategorias($api),
            'proveedores' => $this->listaProveedores($api, $r->json('supplier_id')),
        ]);
    }

    public function update(int $id, Request $request, ApiService $api)
    {
        $request->validate($this->reglasProducto($request), $this->mensajes());

        try {
            $r = $api->put("products/{$id}", $this->datosProducto($request), session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible actualizar el producto.');
        }

        return redirect()->route('products.show', $id)->with('exito', 'Producto actualizado correctamente.');
    }

    /** Desactiva el producto (el catalogo no borra: marca active = false). */
    public function destroy(int $id, ApiService $api)
    {
        try {
            $r = $api->delete("products/{$id}", session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible desactivar el producto.');
        }

        return redirect()->route('products.index')->with('exito', 'Producto desactivado. Puedes reactivarlo desde el filtro "Inactivos".');
    }

    public function activate(int $id, ApiService $api)
    {
        try {
            $r = $api->put("products/{$id}", ['active' => true], session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible reactivar el producto.');
        }

        return redirect()->route('products.show', $id)->with('exito', 'Producto reactivado.');
    }

    /** Registra un producto del catalogo en inventario (saldo inicial, minimo y ubicacion). */
    public function registerInventory(int $id, Request $request, ApiService $api)
    {
        $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
            'minimum_stock' => ['nullable', 'integer', 'min:0'],
            'maximum_stock' => $this->reglaMaximo($request, 'minimum_stock'),
            'location' => ['nullable', 'string', 'max:255'],
        ], $this->mensajes());

        $datos = array_filter([
            'product_id' => $id,
            'quantity' => (int) $request->input('quantity'),
            'minimum_stock' => $request->input('minimum_stock'),
            'maximum_stock' => $request->input('maximum_stock'),
            'location' => trim((string) $request->input('location')),
        ], fn ($v) => $v !== null && $v !== '');

        try {
            $r = $api->post('inventory', $datos, session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible registrar el producto en inventario.');
        }

        return redirect()->route('products.show', $id)->with('exito', 'Producto registrado en inventario.');
    }

    /** Cambia el stock minimo y la ubicacion (puede cambiar el estado: disponible / stock bajo). */
    public function updateInventory(int $id, Request $request, ApiService $api)
    {
        $request->validate([
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'maximum_stock' => $this->reglaMaximo($request, 'minimum_stock'),
            'location' => ['nullable', 'string', 'max:255'],
        ], $this->mensajes());

        $datos = [
            'minimum_stock' => (int) $request->input('minimum_stock'),
            'maximum_stock' => $request->filled('maximum_stock') ? (int) $request->input('maximum_stock') : null,
            'location' => trim((string) $request->input('location')) ?: null,
        ];

        try {
            $r = $api->put("inventory/{$id}", $datos, session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible actualizar el inventario.');
        }

        return redirect()->route('products.show', $id)->with('exito', 'Parámetros de inventario actualizados.');
    }

    /**
     * Entrada, salida, ajuste o devolucion de cliente. En un ajuste la cantidad es el stock final.
     * El gateway envia el usuario del JWT, que queda registrado en el kardex.
     */
    public function moveStock(int $id, Request $request, ApiService $api)
    {
        $request->validate([
            'type' => ['required', 'in:entry,exit,adjustment,customer_return'],
            'quantity' => ['required', 'integer', $request->input('type') === 'adjustment' ? 'min:0' : 'min:1'],
            'description' => ['nullable', 'required_if:type,customer_return', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100'],
            'warehouse_id' => ['nullable', 'integer'],
        ], ['description.required_if' => 'Indica el motivo de la devolución.'] + $this->mensajes());

        $datos = array_filter([
            'type' => $request->input('type'),
            'quantity' => (int) $request->input('quantity'),
            'description' => trim((string) $request->input('description')),
            'reference' => trim((string) $request->input('reference')),
            'warehouse_id' => (int) $request->input('warehouse_id') ?: null,
        ], fn ($v) => $v !== null && $v !== '');

        try {
            $r = $api->post("inventory/{$id}/movements", $datos, session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if ($r->status() === 422 && $r->json('available') !== null) {
            return back()->withInput()->withErrors(['quantity' => $r->json('message')]);
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible registrar el movimiento.');
        }

        return redirect()->route('products.show', $id)->with('exito', 'Movimiento registrado. El stock quedó en ' . ($r->json('inventory.quantity') ?? '—') . ' unidades.');
    }

    /** Pasa unidades de una bodega a otra (RF04, RF05). Los campos se llaman distinto a los de moveStock: comparten pagina. */
    public function transferStock(int $id, Request $request, ApiService $api)
    {
        $request->validate([
            'origen' => ['required', 'integer'],
            'destino' => ['required', 'integer', 'different:origen'],
            'unidades' => ['required', 'integer', 'min:1'],
            'motivo_traslado' => ['nullable', 'string', 'max:255'],
        ], ['destino.different' => 'Elige una bodega distinta a la de origen.'] + $this->mensajes());

        try {
            $r = $api->post("inventory/{$id}/transfers", [
                'from_warehouse_id' => (int) $request->input('origen'),
                'to_warehouse_id' => (int) $request->input('destino'),
                'quantity' => (int) $request->input('unidades'),
                'description' => trim((string) $request->input('motivo_traslado')) ?: null,
            ], session('api_token'));
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if ($r->status() === 422) {
            return back()->withInput()->withErrors(array_filter([
                'origen' => $r->json('errors.from_warehouse_id.0'),
                'destino' => $r->json('errors.to_warehouse_id.0'),
                'unidades' => $r->json('errors.quantity.0') ?? ($r->json('errors') ? null : $r->json('message')),
            ]));
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible registrar el traslado.');
        }

        return redirect()->route('products.show', $id)->with('exito', 'Traslado registrado. El total del producto no cambia.');
    }

    // ------------------------------------------------------------------

    // Inventario indexado por product_id; nulo si ms-inventory no responde
    private function inventarioPorProducto(ApiService $api, array $filtros): ?array
    {
        try {
            $r = $api->get('inventory?' . http_build_query($filtros), session('api_token'));
        } catch (Throwable $e) {
            return null;
        }

        return $r->successful() ? array_column($r->json('data') ?? [], null, 'product_id') : null;
    }

    // El máximo es opcional; si se indica, debe superar al mínimo (RF16). Sin mínimo, ms-inventory aplica 5.
    private function reglaMaximo(Request $request, string $campoMinimo): array
    {
        $minimo = $request->filled($campoMinimo) ? (int) $request->input($campoMinimo) : 5;

        return ['nullable', 'integer', 'gt:' . $minimo];
    }

    private function reglasProducto(Request $request): array
    {
        return [
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['required', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            'unit' => ['required', 'string', 'max:30'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock_inicial' => ['nullable', 'integer', 'min:0'],
            'stock_minimo' => ['nullable', 'integer', 'min:0'],
            'stock_maximo' => $this->reglaMaximo($request, 'stock_minimo'),
            'ubicacion' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function datosProducto(Request $request): array
    {
        return [
            'code' => trim((string) $request->input('code')),
            'name' => trim((string) $request->input('name')),
            'description' => trim((string) $request->input('description')) ?: null,
            'category_id' => (int) $request->input('category_id'),
            'supplier_id' => $request->filled('supplier_id') ? (int) $request->input('supplier_id') : null,
            'unit' => trim((string) $request->input('unit')),
            'price' => $request->input('price'),
        ];
    }

    private function mensajes(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'integer' => 'Debe ser un número entero.',
            'numeric' => 'Debe ser un número.',
            'gt' => 'Debe ser mayor que el stock mínimo (:value).',
            'min' => 'El valor no puede ser menor que :min.',
            'max' => 'Es demasiado largo (máximo :max).',
            'in' => 'Valor no válido.',
        ];
    }
}
