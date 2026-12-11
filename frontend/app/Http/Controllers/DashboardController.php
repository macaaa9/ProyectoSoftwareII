<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Throwable;

class DashboardController extends Controller
{
    /**
     * Panel de indicadores (RF14) y alertas de stock (RF09).
     * Los indicadores vienen de ms-reportes y los productos de ms-catalog, ambos por el API Gateway.
     */
    public function index(ApiService $api)
    {
        $token = session('api_token');

        try {
            $productos = $api->get('products?per_page=5', $token);
            $kpis = $api->get('reportes/dashboard', $token);
        } catch (Throwable $e) {
            return view('dashboard.index', ['sinConexion' => true]);
        }

        if ($this->tokenRechazado($productos, $kpis)) {
            return $this->volverAlLogin();
        }

        return view('dashboard.index', [
            'sinConexion' => false,
            'kpis' => $kpis->successful() ? $kpis->json() : null,
            'productos' => $productos->successful() ? ($productos->json('data') ?? []) : null,
            'totalProductos' => $productos->successful() ? ($productos->json('total') ?? 0) : null,
        ]);
    }
}
