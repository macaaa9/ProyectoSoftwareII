<?php

namespace Tests\Feature;

use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** El gateway pregunta a ms-identity si la sesión sigue vigente (RF08). */
class SesionVigenteTest extends TestCase
{
    private const SECRETO = 'clave-solo-para-pruebas-de-32-bytes-o-mas';

    /** Respuesta de ms-identity: un código HTTP, o null si no responde */
    private ?int $sesion = 200;

    private int $consultas = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['gateway.jwt_secret' => self::SECRETO]);
        Http::fake([
            '*/auth/session' => function () {
                $this->consultas++;
                if ($this->sesion === null) {
                    throw new ConnectionException('sin respuesta');
                }

                return Http::response([], $this->sesion);
            },
            '*' => Http::response(['ok' => true]),
        ]);
    }

    protected function tearDown(): void
    {
        Cache::store('file')->flush();
        parent::tearDown();
    }

    private function pedir(string $metodo, string $ruta, string $sub = '7')
    {
        $token = JWT::encode(['sub' => $sub, 'role' => 'Administrator', 'exp' => 4102444800], self::SECRETO, 'HS256');

        return $this->json($metodo, "/api/$ruta", [], ['Authorization' => "Bearer $token"]);
    }

    public function test_una_sesion_anulada_recibe_401_y_no_llega_al_microservicio(): void
    {
        $this->sesion = 401;

        $this->pedir('GET', 'products')->assertStatus(401);
        $this->pedir('POST', 'products')->assertStatus(401);
        $this->pedir('GET', 'reportes/dashboard')->assertStatus(401);
        Http::assertNotSent(fn ($r) => ! str_ends_with($r->url(), '/auth/session'));
    }

    public function test_las_consultas_recuerdan_la_respuesta_unos_segundos(): void
    {
        $this->pedir('GET', 'products')->assertOk();
        $this->pedir('GET', 'categories')->assertOk();
        $this->assertSame(1, $this->consultas);

        $this->pedir('GET', 'products', '8')->assertOk(); // otro usuario
        $this->assertSame(2, $this->consultas);

        $this->travel(6)->seconds();
        $this->sesion = 401;
        $this->pedir('GET', 'products')->assertStatus(401);
    }

    public function test_las_escrituras_se_comprueban_siempre(): void
    {
        $this->pedir('GET', 'products')->assertOk();
        $this->sesion = 401;
        $this->pedir('POST', 'products')->assertStatus(401);
        $this->pedir('POST', 'inventory/1/movements')->assertStatus(401);
    }

    public function test_al_cerrar_sesion_se_olvida_la_respuesta_guardada(): void
    {
        $this->pedir('GET', 'products')->assertOk();
        $this->pedir('POST', 'auth/logout')->assertOk();
        $this->sesion = 401;
        $this->pedir('GET', 'products')->assertStatus(401);
    }

    public function test_si_identidad_no_responde_se_consulta_pero_no_se_escribe(): void
    {
        foreach ([null, 500] as $fallo) {
            $this->sesion = $fallo;
            $this->pedir('GET', 'products')->assertOk();
            $this->pedir('POST', 'products')->assertStatus(503);
        }
        Http::assertNotSent(fn ($r) => $r->method() === 'POST');
    }

    public function test_recuperar_la_contrasena_no_exige_token(): void
    {
        $this->postJson('/api/auth/forgot-password')->assertOk();
        $this->postJson('/api/auth/reset-password')->assertOk();
        $this->assertSame(0, $this->consultas);

        // El envío de correos es interno
        $this->pedir('POST', 'emails/password-reset')->assertNotFound();
        $this->postJson('/api/auth/logout')->assertStatus(401);
        $this->putJson('/api/auth/password')->assertStatus(401);
    }
}
