<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** La documentación es pública; los datos no (RNF08, RNF07). */
class DocumentacionTest extends TestCase
{
    public function test_la_documentacion_no_exige_token(): void
    {
        config(['gateway.jwt_secret' => 'clave-solo-para-pruebas-de-32-bytes-o-mas']);
        Http::fake(['*' => Http::response('openapi: 3.0.3', 200, ['Content-Type' => 'application/yaml'])]);

        $indice = $this->get('/api/docs')->assertOk();

        foreach (['identity', 'catalog', 'inventory', 'purchase', 'notifications'] as $s) {
            $indice->assertSee("/api/$s/docs");
            $this->get("/api/$s/docs")->assertOk();
            $this->get("/api/$s/openapi.yaml")->assertOk();
            Http::assertSent(fn ($r) => $r->url() === config("gateway.services.$s").'/api/openapi.yaml');
        }

        $this->getJson('/api/inventory/1')->assertStatus(401);
        $this->getJson('/api/identity/users')->assertNotFound();
        $this->postJson('/api/inventory/docs')->assertStatus(401);
    }
}
