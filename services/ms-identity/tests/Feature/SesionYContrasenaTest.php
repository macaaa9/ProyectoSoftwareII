<?php

namespace Tests\Feature;

use App\Models\PasswordResetCode;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Cierre de sesión, cambio y recuperación de contraseña (RF08). */
class SesionYContrasenaTest extends TestCase
{
    use RefreshDatabase;

    private const SECRETO = 'clave-solo-para-pruebas-de-32-bytes-o-mas';

    private User $ana;

    /** Correos que recibió ms-notifications (simulado) */
    private array $correos = [];

    private int $respuestaCorreo = 201;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jwt.secret' => self::SECRETO]);
        Http::fake(['*/api/emails/password-reset' => function ($peticion) {
            $this->correos[] = $peticion->data();

            return Http::response([], $this->respuestaCorreo);
        }]);
        $this->seed(DatabaseSeeder::class);
        $this->ana = User::create([
            'name' => 'Ana', 'email' => 'ana@papiers.test', 'password' => Hash::make('Clave12345!'),
            'role_id' => Role::where('name', 'Seller')->value('id'),
        ])->fresh();
    }

    private function entrar(string $clave = 'Clave12345!')
    {
        return $this->postJson('/api/auth/login', ['email' => 'ana@papiers.test', 'password' => $clave]);
    }

    private function token(): string
    {
        return $this->entrar()->assertOk()->json('access_token');
    }

    private function vigente(string $token, bool $esperado = true): void
    {
        $this->withToken($token)->getJson('/api/auth/session')->assertStatus($esperado ? 200 : 401);
    }

    private function pedir(string $correo = 'ana@papiers.test')
    {
        return $this->postJson('/api/auth/forgot-password', ['email' => $correo]);
    }

    /** Pide un código y lo lee de la petición que recibió ms-notifications */
    private function codigo(): string
    {
        $this->travel(61)->seconds(); // espera mínima entre dos correos
        $antes = count($this->correos);
        $this->pedir()->assertOk();
        $this->assertCount($antes + 1, $this->correos);

        return end($this->correos)['code'];
    }

    private function recuperar(string $codigo, string $clave = 'Nueva12345!', string $correo = 'ana@papiers.test')
    {
        return $this->postJson('/api/auth/reset-password', ['email' => $correo, 'code' => $codigo, 'password' => $clave]);
    }

    public function test_cerrar_sesion_anula_solo_ese_token(): void
    {
        [$uno, $dos] = [$this->token(), $this->token()];
        $this->vigente($uno);

        $this->withToken($uno)->postJson('/api/auth/logout')->assertOk();
        $this->vigente($uno, false);
        $this->vigente($dos);
        $this->withToken($uno)->postJson('/api/auth/logout')->assertStatus(401);

        // Al cerrar otra sesión se limpian los tokens que ya vencieron
        DB::table('revoked_tokens')->update(['expires_at' => now()->subMinute()]);
        $this->withToken($dos)->postJson('/api/auth/logout')->assertOk();
        $this->assertSame(1, DB::table('revoked_tokens')->count());
    }

    public function test_tokens_no_validos(): void
    {
        $this->getJson('/api/auth/session')->assertStatus(401);
        $this->vigente('abc.def.ghi', false);
        $this->vigente(JWT::encode(['sub' => $this->ana->id, 'exp' => time() + 60], 'otra-clave-de-al-menos-32-caracteres-x', 'HS256'), false);
        $this->vigente(JWT::encode(['sub' => $this->ana->id, 'exp' => time() - 60], self::SECRETO, 'HS256'), false);

        // Los tokens emitidos antes de esta versión no traen "ver": siguen sirviendo hasta que venzan
        $this->vigente(JWT::encode(['sub' => $this->ana->id, 'exp' => time() + 60], self::SECRETO, 'HS256'));
    }

    public function test_inactivar_cambiar_el_rol_o_eliminar_cierra_las_sesiones(): void
    {
        $url = "/api/users/{$this->ana->id}";

        $t = $this->token();
        $this->putJson($url, ['name' => 'Ana María'])->assertOk();
        $this->vigente($t);

        $this->putJson($url, ['active' => false])->assertOk();
        $this->vigente($t, false);
        $this->putJson($url, ['active' => true])->assertOk();
        $this->vigente($t, false); // reactivar no revive las sesiones viejas

        $t = $this->token();
        $this->putJson($url, ['role_id' => Role::where('name', 'Administrator')->value('id')])->assertOk();
        $this->vigente($t, false);

        $t = $this->token();
        $this->deleteJson($url)->assertOk();
        $this->vigente($t, false);
    }

    public function test_cambiar_la_contrasena_propia(): void
    {
        [$t, $otra] = [$this->token(), $this->token()];
        $cambiar = fn ($actual, $nueva) => $this->withToken($t)->putJson('/api/auth/password', ['current_password' => $actual, 'password' => $nueva]);

        $cambiar('mala', 'Nueva12345!')->assertStatus(422)->assertJsonValidationErrors('current_password');
        $cambiar('Clave12345!', 'corta')->assertStatus(422)->assertJsonValidationErrors('password');
        $cambiar('Clave12345!', 'Clave12345!')->assertStatus(422);
        $this->vigente($t);

        $nuevo = $cambiar('Clave12345!', 'Nueva12345!')->assertOk()->json('access_token');
        $this->vigente($nuevo);
        $this->vigente($t, false);
        $this->vigente($otra, false);
        $this->entrar()->assertStatus(401);
        $this->entrar('Nueva12345!')->assertOk();
    }

    public function test_recuperar_con_un_codigo_de_un_solo_uso(): void
    {
        $t = $this->token();
        $codigo = $this->codigo();
        $this->assertMatchesRegularExpression('/^[2-9A-HJ-NP-Z]{4}-[2-9A-HJ-NP-Z]{4}$/', $codigo);
        $this->assertStringNotContainsString(str_replace('-', '', $codigo), PasswordResetCode::first()->toJson());

        $this->recuperar($codigo, 'corta')->assertStatus(422);
        // Se acepta en minúsculas y sin guion
        $this->recuperar(strtolower(str_replace('-', ' ', $codigo)))->assertOk();

        $this->vigente($t, false);
        $this->entrar()->assertStatus(401);
        $this->entrar('Nueva12345!')->assertOk();
        $this->recuperar($codigo, 'Otra123456!')->assertStatus(422);
        $this->entrar('Nueva12345!')->assertOk();
    }

    public function test_codigos_rechazados(): void
    {
        $viejo = $this->codigo();
        $codigo = $this->codigo();
        $this->recuperar($viejo)->assertStatus(422); // generar otro anula el anterior
        $this->recuperar($codigo, correo: 'nadie@papiers.test')->assertStatus(422);
        $this->recuperar($codigo, correo: 'admin@papiers.test')->assertStatus(422);

        // Vencido
        $this->travel(31)->minutes();
        $this->recuperar($codigo)->assertStatus(422);

        // Demasiados intentos: deja de servir aunque luego se escriba bien
        $codigo = $this->codigo();
        for ($i = 0; $i < 5; $i++) {
            $this->recuperar('AAAA-AAAA')->assertStatus(422);
        }
        $this->recuperar($codigo)->assertStatus(422);

        // Usuario inactivo: no sirve el que tenía ni se envía otro
        $codigo = $this->codigo();
        $enviados = count($this->correos);
        $this->putJson("/api/users/{$this->ana->id}", ['active' => false])->assertOk();
        $this->recuperar($codigo)->assertStatus(422);
        $this->travel(61)->seconds();
        $this->pedir()->assertOk();
        $this->assertSame($enviados, count($this->correos));
    }

    public function test_pedir_el_codigo_no_revela_si_el_correo_existe(): void
    {
        $existe = $this->pedir()->assertOk()->json();
        $this->assertSame($existe, $this->pedir('nadie@papiers.test')->assertOk()->json());
        $this->assertCount(1, $this->correos);
        $this->assertSame(['ana@papiers.test', 'Ana', 30], [$this->correos[0]['email'], $this->correos[0]['name'], $this->correos[0]['minutes']]);

        // Pedirlo varias veces seguidas no llena el buzón
        $this->pedir()->assertOk();
        $this->assertCount(1, $this->correos);

        $this->pedir('no-es-un-correo')->assertStatus(422);
    }

    public function test_si_el_correo_no_sale_se_puede_pedir_otro_enseguida(): void
    {
        $this->respuestaCorreo = 502;
        $this->pedir()->assertOk();
        $this->assertSame(0, PasswordResetCode::count());

        $this->respuestaCorreo = 201;
        $this->pedir()->assertOk();
        $this->recuperar(end($this->correos)['code'])->assertOk();
    }

    public function test_el_login_se_bloquea_un_minuto_tras_cinco_fallos(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->entrar('incorrecta')->assertUnauthorized();
        }
        $this->entrar()->assertOk(); // acertar reinicia la cuenta

        for ($i = 0; $i < 5; $i++) {
            $this->entrar('incorrecta')->assertUnauthorized();
        }
        $this->entrar()->assertStatus(429)->assertHeader('Retry-After');
        // Cambiar mayúsculas no lo evita, y los demás usuarios siguen entrando
        $this->postJson('/api/auth/login', ['email' => 'ANA@papiers.test', 'password' => 'x'])->assertStatus(429);
        $this->postJson('/api/auth/login', ['email' => 'otra@papiers.test', 'password' => 'x'])->assertUnauthorized();

        $this->travel(61)->seconds();
        $this->entrar()->assertOk();
    }
}
