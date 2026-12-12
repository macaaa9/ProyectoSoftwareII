<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Throwable;

/**
 * Productos por reponer (RF20). ms-inventory decide cuáles son y calcula la cantidad sugerida;
 * ms-catalog aporta el código y el nombre. Los productos inactivos no se reponen.
 */
class ReposicionController extends Controller
{
    private const MAXIMO_POR_PAGINA = 100; // límite de ms-catalog

    public function index(ApiService $api)
    {
        $token = session('api_token');
        $error = ['apiError' => true, 'filas' => []];

        try {
            $r = $api->get('inventory/replenishment', $token);
            if ($this->tokenRechazado($r)) {
                return $this->volverAlLogin();
            }
            if (! $r->successful()) {
                return view('reposicion.index', $error);
            }

            $porReponer = $r->json('data') ?? [];
            $productos = [];
            foreach (array_chunk(array_column($porReponer, 'product_id'), self::MAXIMO_POR_PAGINA) as $ids) {
                $p = $api->get('products?' . http_build_query([
                    'ids' => implode(',', $ids), 'per_page' => self::MAXIMO_POR_PAGINA,
                ]), $token);
                if (! $p->successful()) {
                    return view('reposicion.index', $error);
                }
                $productos += array_column($p->json('data') ?? [], null, 'id');
            }
        } catch (Throwable $e) {
            return view('reposicion.index', $error);
        }

        $filas = [];
        foreach ($porReponer as $inventario) {
            if (isset($productos[$inventario['product_id']])) {
                $filas[] = ['inventario' => $inventario, 'producto' => $productos[$inventario['product_id']]];
            }
        }

        return view('reposicion.index', ['apiError' => false, 'filas' => $filas]);
    }
}
