<?php

namespace Tests\Feature;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Permisos por rol en el API Gateway (RF07, RNF07). Los microservicios se simulan con Http::fake().
 */
class AutorizacionPorRolTest extends TestCase
{
    private const SECRETO = 'clave-solo-para-pruebas-de-32-bytes-o-mas';

    protected function setUp(): void
    {
        parent::setUp();

        config(['gateway.jwt_secret' => self::SECRETO]);
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
    }

    protected function tearDown(): void
    {
        Cache::store('file')->flush();
        parent::tearDown();
    }

    /** Peticiones que llegaron a un microservicio, sin contar la comprobación de la sesión en ms-identity */
    private function reenviadas(): int
    {
        return Http::recorded(fn ($r) => ! str_ends_with($r->url(), '/auth/session'))->count();
    }

    private function pedir(string $metodo, string $ruta, ?string $rol, int $vence = 600)
    {
        $encabezados = $rol ? ['Authorization' => 'Bearer '.JWT::encode(
            ['sub' => '7', 'role' => $rol, 'exp' => time() + $vence], self::SECRETO, 'HS256'
        )] : [];

        return $this->json($metodo, '/api/'.$ruta, [], $encabezados);
    }

    public static function soloAdministrador(): array
    {
        return self::casos([
            'GET users', 'POST users', 'DELETE users/1', 'GET roles', 'GET roles/1',
            'PUT users/1', 'POST roles', 'PUT roles/1', 'DELETE roles/1',
            'POST products', 'PUT products/1', 'PATCH products/1', 'DELETE products/1',
            'POST categories', 'PUT categories/1', 'PATCH categories/1', 'DELETE categories/1',
            'POST suppliers', 'PUT suppliers/1', 'DELETE suppliers/1',
            'POST purchase-orders', 'PATCH purchase-orders/1/status',
            'POST purchase-orders/1/receipts', 'POST purchase-orders/1/returns', 'POST purchase-orders/1/confirm-pending',
            'POST inventory/operations',
            'POST inventory', 'PUT inventory/1',
            'POST warehouses', 'PUT warehouses/1', 'DELETE warehouses/1',
            'POST notifications', 'PATCH notifications/1/sent', 'DELETE notifications/1',
        ]);
    }

    public static function cualquierRol(): array
    {
        return self::casos([
            'POST auth/logout', 'PUT auth/password',
            'GET products', 'GET products/1', 'GET products/1/movements', 'GET categories', 'GET categories/1',
            'GET suppliers', 'GET suppliers/1', 'GET purchase-orders', 'GET purchase-orders/1',
            'GET inventory', 'GET inventory/low-stock', 'GET movements', 'GET movements/1',
            'GET warehouses', 'GET warehouses/1', 'POST inventory/1/transfers',
            'POST inventory/1/movements', 'POST inventory/check-availability',
            'GET notifications', 'PATCH notifications/1/read',
            'GET auditoria', 'GET reportes/dashboard',
        ]);
    }

    private static function casos(array $peticiones): array
    {
        return array_combine($peticiones, array_map(fn ($p) => explode(' ', $p), $peticiones));
    }

    #[DataProvider('soloAdministrador')]
    public function test_las_rutas_administrativas_exigen_el_rol_administrator(string $metodo, string $ruta): void
    {
        $this->pedir($metodo, $ruta, null)->assertStatus(401);
        $this->pedir($metodo, $ruta, 'Seller')->assertStatus(403);
        $this->assertSame(0, $this->reenviadas());

        $this->pedir($metodo, $ruta, 'Administrator')->assertOk();
        $this->assertSame(1, $this->reenviadas());
    }

    #[DataProvider('cualquierRol')]
    public function test_seller_puede_consultar_y_registrar_movimientos(string $metodo, string $ruta): void
    {
        $this->pedir($metodo, $ruta, null)->assertStatus(401);
        $this->assertSame(0, $this->reenviadas());

        $this->pedir($metodo, $ruta, 'Seller')->assertOk();
        Http::assertSent(fn ($r) => ! str_ends_with($r->url(), '/auth/session') && $r->hasHeader('X-User-Id', '7') && $r->hasHeader('X-User-Role', 'Seller'));
    }

    public function test_un_token_vencido_se_rechaza(): void
    {
        $this->pedir('GET', 'products', 'Administrator', -60)->assertStatus(401);
        $this->assertSame(0, $this->reenviadas());
    }
}
