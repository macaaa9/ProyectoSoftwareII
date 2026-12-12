<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Throwable;

/**
 * Proveedores de ms-purchase y sus productos (RF03). El proveedor de cada producto se guarda en
 * ms-catalog: asociar un producto es editar su proveedor.
 */
class ProveedorController extends Controller
{
    public function index(Request $request, ApiService $api)
    {
        $q = trim((string) $request->query('q', ''));
        $inactivos = $request->query('estado') === 'inactivos';
        $base = ['q' => $q, 'inactivos' => $inactivos];

        $consulta = http_build_query(array_filter(['q' => $q]) + [
            'active' => $inactivos ? 0 : 1, 'per_page' => 50, 'page' => max(1, (int) $request->query('page', 1)),
        ]);

        try {
            $r = $api->get('suppliers?' . $consulta, session('api_token'));
        } catch (Throwable $e) {
            return view('proveedores.index', $base + ['apiError' => true]);
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        return view('proveedores.index', $base + [
            'apiError' => ! $r->successful(),
            'proveedores' => $r->json('data') ?? [],
            'total' => $r->json('total') ?? 0,
            'pagina' => $r->json('current_page') ?? 1,
            'paginas' => $r->json('last_page') ?? 1,
        ]);
    }

    /** Ficha: datos del proveedor, sus productos y, para el administrador, los que puede asociarle. */
    public function show(int $id, ApiService $api)
    {
        try {
            $r = $api->get("suppliers/{$id}", session('api_token'));
        } catch (Throwable $e) {
            return redirect()->route('proveedores.index')->with('error', 'No fue posible conectar con el API Gateway.');
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        if (! $r->successful()) {
            return redirect()->route('proveedores.index')->with('error', 'El proveedor no existe o no se pudo consultar.');
        }

        $productos = $this->productos($api);

        return view('proveedores.show', [
            'proveedor' => $r->json(),
            'productos' => $productos === null ? null : array_filter($productos, fn ($p) => (int) $p['supplier_id'] === $id),
            'disponibles' => array_filter($productos ?? [], fn ($p) => (int) $p['supplier_id'] !== $id),
        ]);
    }

    public function store(Request $request, ApiService $api)
    {
        return $this->guardar($request, fn ($datos) => $api->post('suppliers', $datos, session('api_token')),
            fn ($r) => route('proveedores.index'), 'Proveedor creado correctamente.');
    }

    public function edit(int $id, ApiService $api)
    {
        try {
            $r = $api->get("suppliers/{$id}", session('api_token'));
        } catch (Throwable $e) {
            return redirect()->route('proveedores.index')->with('error', 'No fue posible conectar con el API Gateway.');
        }

        if ($this->tokenRechazado($r)) {
            return $this->volverAlLogin();
        }

        if (! $r->successful()) {
            return redirect()->route('proveedores.index')->with('error', 'El proveedor no existe o no se pudo consultar.');
        }

        return view('proveedores.edit', ['proveedor' => $r->json()]);
    }

    public function update(int $id, Request $request, ApiService $api)
    {
        return $this->guardar($request, fn ($datos) => $api->put("suppliers/{$id}", $datos, session('api_token')),
            fn ($r) => route('proveedores.show', $id), 'Proveedor actualizado correctamente.');
    }

    /** Da de baja: deja de ofrecerse en órdenes y productos, pero conserva su historial. */
    public function destroy(int $id, ApiService $api)
    {
        return $this->enviar(fn () => $api->delete("suppliers/{$id}", session('api_token')),
            'Proveedor desactivado. Puedes reactivarlo desde el filtro "Inactivos".');
    }

    public function activate(int $id, ApiService $api)
    {
        return $this->enviar(fn () => $api->put("suppliers/{$id}", ['active' => true], session('api_token')), 'Proveedor reactivado.');
    }

    public function attachProduct(int $id, Request $request, ApiService $api)
    {
        $request->validate(['product_id' => ['required', 'integer', 'min:1']], ['product_id.*' => 'Selecciona un producto.']);

        return $this->enviar(fn () => $api->put('products/' . (int) $request->input('product_id'), ['supplier_id' => $id], session('api_token')),
            'Producto asociado al proveedor.');
    }

    public function detachProduct(int $id, int $producto, ApiService $api)
    {
        return $this->enviar(fn () => $api->put("products/{$producto}", ['supplier_id' => null], session('api_token')),
            'El producto quedó sin proveedor.');
    }

    // ------------------------------------------------------------------

    /** Productos activos del catálogo, en orden alfabético; nulo si ms-catalog no responde. */
    private function productos(ApiService $api): ?array
    {
        $productos = [];
        $pagina = 1;

        try {
            do {
                $r = $api->get('products?' . http_build_query(['active' => 1, 'per_page' => 100, 'page' => $pagina]), session('api_token'));
                if (! $r->successful()) {
                    return null;
                }
                array_push($productos, ...($r->json('data') ?? []));
            } while ($pagina++ < (int) $r->json('last_page'));
        } catch (Throwable $e) {
            return null;
        }

        return $productos;
    }

    private function guardar(Request $request, callable $peticion, callable $destino, string $exito)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tax_id' => ['required', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
        ], [
            'required' => 'Este campo es obligatorio.',
            'email' => 'Escribe un correo válido.',
            'max' => 'Es demasiado largo (máximo :max).',
        ]);

        try {
            $r = $peticion($datos);
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if (! $r->successful()) {
            return $this->fallo($r, 'No fue posible guardar el proveedor.');
        }

        return redirect()->to($destino($r))->with('exito', $exito);
    }

    /** Acción de un botón: vuelve a la misma página con el resultado. */
    private function enviar(callable $peticion, string $exito)
    {
        try {
            $r = $peticion();
        } catch (Throwable $e) {
            return $this->sinConexion();
        }

        if ($r->status() === 422) {
            // Estos formularios no tienen campos donde mostrar el error
            return back()->with('error', $r->json('message'));
        }

        return $r->successful() ? back()->with('exito', $exito) : $this->fallo($r);
    }
}
