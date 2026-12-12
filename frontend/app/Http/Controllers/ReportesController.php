<?php

namespace App\Http\Controllers;

use App\Services\ApiService;
use Illuminate\Http\Request;
use Throwable;

class ReportesController extends Controller
{
    /**
     * Existencias por producto y bodega, con su estado de stock (ms-reportes).
     */
    public function existencias(Request $request, ApiService $api)
    {
        $filtros = [
            'estado' => in_array($request->query('estado'), ['disponible', 'stock_bajo', 'agotado'], true)
                ? $request->query('estado') : null,
            'bodega' => ((int) $request->query('bodega')) ?: null,
            'q' => trim((string) $request->query('q', '')) ?: null,
        ];

        return $this->listar($api, 'reportes/existencias', $filtros, $request, 'reportes.existencias', ['bodegas' => $this->listaBodegas($api)]);
    }

    /**
     * Kardex: historico inmutable de movimientos de inventario (RF10, ms-auditoria).
     */
    public function auditoria(Request $request, ApiService $api)
    {
        $filtros = [
            'producto' => ((int) $request->query('producto')) ?: null,
            'tipo' => strtoupper(trim((string) $request->query('tipo', ''))) ?: null,
        ];

        return $this->listar($api, 'auditoria', $filtros, $request, 'reportes.auditoria');
    }

    private function listar(ApiService $api, string $ruta, array $filtros, Request $request, string $vista, array $extra = [])
    {
        $pagina = max(1, (int) $request->query('pagina', 1));
        $consulta = http_build_query(array_filter($filtros) + ['pagina' => $pagina, 'por_pagina' => 25]);

        try {
            $response = $api->get($ruta . '?' . $consulta, session('api_token'));
        } catch (Throwable $e) {
            return view($vista, $extra + ['apiError' => true, 'filtros' => $filtros]);
        }

        if ($this->tokenRechazado($response)) {
            return $this->volverAlLogin();
        }

        return view($vista, $extra + [
            'apiError' => ! $response->successful(),
            'filtros' => $filtros,
            'filas' => $response->json('datos') ?? [],
            'pagina' => $response->json('paginacion.pagina') ?? 1,
            'paginas' => $response->json('paginacion.paginas') ?? 1,
            'total' => $response->json('paginacion.total') ?? 0,
            'resumen' => $response->json('resumen') ?? [],
        ]);
    }
}
