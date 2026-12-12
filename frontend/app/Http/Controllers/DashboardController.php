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

        $kpisDatos = $kpis->successful() ? $kpis->json() : null;

        return view('dashboard.index', [
            'sinConexion' => false,
            'kpis' => $kpisDatos,
            'productos' => $productos->successful() ? ($productos->json('data') ?? []) : null,
            'totalProductos' => $productos->successful() ? ($productos->json('total') ?? 0) : null,
            // Detalle de las alertas: mismos datos de ms-reportes/existencias que ya muestra la pantalla Existencias.
            'agotados' => $kpisDatos ? $this->existenciasPorEstado($api, $token, 'agotado') : [],
            'stockBajo' => $kpisDatos ? $this->existenciasPorEstado($api, $token, 'stock_bajo') : [],
        ]);
    }

    /**
     * Primeras existencias de un estado. Es informacion complementaria: si falla,
     * el dashboard sigue funcionando y la tarjeta de alertas solo muestra los totales.
     */
    private function existenciasPorEstado(ApiService $api, ?string $token, string $estado): array
    {
        try {
            $r = $api->get('reportes/existencias?' . http_build_query(['estado' => $estado, 'por_pagina' => 4]), $token);

            return $r->successful() ? array_slice($r->json('datos') ?? [], 0, 4) : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}
