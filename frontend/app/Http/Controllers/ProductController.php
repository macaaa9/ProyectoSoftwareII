<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Throwable;

class ProductController extends Controller
{
    /**
     * Listado de productos de ms-catalog con busqueda por nombre o codigo (RF12).
     */
    public function index(Request $request, ApiService $api)
    {
        $q = trim((string) $request->query('q', ''));
        $consulta = http_build_query(array_filter([
            'q' => $q,
            'per_page' => 50,
            'page' => max(1, (int) $request->query('page', 1)),
        ]));

        try {
            $response = $api->get('products?' . $consulta, session('api_token'));
        } catch (Throwable $e) {
            return view('products.index', ['apiError' => true, 'q' => $q]);
        }

        if ($this->tokenRechazado($response)) {
            return $this->volverAlLogin();
        }

        return view('products.index', [
            'apiError' => ! $response->successful(),
            'q' => $q,
            'productos' => $response->json('data') ?? [],
            'pagina' => $response->json('current_page') ?? 1,
            'paginas' => $response->json('last_page') ?? 1,
            'total' => $response->json('total') ?? 0,
        ]);
    }
}
