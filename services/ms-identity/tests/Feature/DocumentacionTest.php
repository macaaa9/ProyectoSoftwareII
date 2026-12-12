<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Documentación de la API (RNF08): debe describir exactamente las rutas que existen. */
class DocumentacionTest extends TestCase
{
    public function test_se_publica_la_documentacion(): void
    {
        $this->get('/api/docs')->assertOk();
        $this->get('/api/openapi.yaml')->assertOk()->assertHeader('Content-Type', 'application/yaml');
    }

    public function test_todas_las_rutas_estan_documentadas(): void
    {
        $reales = [];
        foreach (Route::getRoutes() as $ruta) {
            $uri = $ruta->uri();
            if (str_starts_with($uri, 'api/') && ! in_array($uri, ['api/docs', 'api/openapi.yaml'], true)) {
                // methods()[0]: PUT y PATCH son la misma ruta en apiResource, y GET incluye HEAD
                $reales[] = $ruta->methods()[0].' '.preg_replace('/\{\w+\}/', '{}', substr($uri, 3));
            }
        }

        $documentadas = [];
        $camino = '';
        foreach (file(resource_path('docs/openapi.yaml'), FILE_IGNORE_NEW_LINES) as $linea) {
            if (preg_match('#^  (/\S*):$#', $linea, $m)) {
                $camino = preg_replace('/\{\w+\}/', '{}', $m[1]);
            } elseif (preg_match('/^    (get|post|put|patch|delete):$/', $linea, $m)) {
                $documentadas[] = strtoupper($m[1]).' '.$camino;
            }
        }

        $this->assertEqualsCanonicalizing($reales, $documentadas);
    }
}
