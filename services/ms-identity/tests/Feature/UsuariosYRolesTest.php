<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Usuarios y roles (RF07). */
class UsuariosYRolesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jwt.secret' => 'clave-solo-para-pruebas-de-32-bytes-o-mas']);
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::firstOrFail();
    }

    private function usuario(string $rol, array $datos = []): User
    {
        $r = $this->postJson('/api/users', $datos + [
            'name' => 'U', 'email' => uniqid().'@papiers.test', 'password' => 'Clave12345!',
            'role_id' => Role::where('name', $rol)->value('id'),
        ])->assertCreated();

        return User::findOrFail($r->json('data.id'));
    }

    private function entrar(User $u)
    {
        return $this->postJson('/api/auth/login', ['email' => $u->email, 'password' => 'Clave12345!']);
    }

    public function test_crear_ver_editar_y_eliminar_un_rol(): void
    {
        $id = $this->postJson('/api/roles', ['name' => 'Bodeguero', 'description' => 'Recibe'])
            ->assertCreated()->assertJsonPath('is_system', false)->assertJsonPath('users_count', 0)->json('id');

        $this->getJson("/api/roles/$id")->assertOk()->assertJsonPath('name', 'Bodeguero');
        $this->putJson("/api/roles/$id", ['name' => 'Almacenista'])->assertOk()->assertJsonPath('name', 'Almacenista')->assertJsonPath('description', 'Recibe');
        $this->getJson('/api/roles')->assertOk()->assertJsonCount(3)->assertJsonPath('0.users_count', 1);
        $this->deleteJson("/api/roles/$id")->assertOk();
        $this->getJson("/api/roles/$id")->assertNotFound();
    }

    public function test_el_nombre_del_rol_es_obligatorio_y_unico(): void
    {
        $this->postJson('/api/roles', [])->assertStatus(422);
        $this->postJson('/api/roles', ['name' => 'Seller'])->assertStatus(422);

        $id = $this->postJson('/api/roles', ['name' => 'Otro'])->json('id');
        $this->putJson("/api/roles/$id", ['name' => 'Seller'])->assertStatus(422);
        $this->putJson("/api/roles/$id", ['name' => ''])->assertStatus(422);
        $this->putJson("/api/roles/$id", ['name' => 'Otro'])->assertOk();
    }

    public function test_los_roles_del_sistema_no_se_renombran_ni_se_eliminan(): void
    {
        foreach (Role::all() as $rol) {
            $this->putJson("/api/roles/{$rol->id}", ['name' => 'X'])->assertStatus(422);
            $this->deleteJson("/api/roles/{$rol->id}")->assertStatus(409);
            $this->putJson("/api/roles/{$rol->id}", ['name' => $rol->name, 'description' => 'Nueva'])->assertOk();
            $this->assertDatabaseHas('roles', ['name' => $rol->name, 'description' => 'Nueva']);
        }
    }

    public function test_no_se_elimina_un_rol_con_usuarios(): void
    {
        $id = $this->postJson('/api/roles', ['name' => 'Bodeguero'])->json('id');
        $u = $this->usuario('Bodeguero');

        $this->deleteJson("/api/roles/$id")->assertStatus(409);
        $this->deleteJson("/api/users/{$u->id}")->assertOk();
        $this->deleteJson("/api/roles/$id")->assertOk();
    }

    public function test_un_usuario_inactivo_no_entra_y_se_puede_reactivar(): void
    {
        $u = $this->usuario('Seller');
        $this->entrar($u)->assertOk();

        $this->putJson("/api/users/{$u->id}", ['active' => false])->assertOk()->assertJsonPath('data.active', false);
        $this->entrar($u)->assertStatus(403);

        // Editar otro dato no lo reactiva
        $this->putJson("/api/users/{$u->id}", ['name' => 'Nuevo'])->assertOk()->assertJsonPath('data.active', false);

        $this->putJson("/api/users/{$u->id}", ['active' => true])->assertOk();
        $this->entrar($u)->assertOk();
    }

    public function test_un_usuario_nuevo_queda_activo_salvo_que_se_indique(): void
    {
        $this->assertTrue($this->usuario('Seller')->active);
        $this->assertFalse($this->usuario('Seller', ['active' => false])->active);
        $this->putJson("/api/users/{$this->admin->id}", ['active' => 'quizas'])->assertStatus(422);
    }

    public function test_siempre_queda_un_administrador_activo(): void
    {
        $url = "/api/users/{$this->admin->id}";
        $seller = Role::where('name', 'Seller')->value('id');
        $intentos = fn () => [
            $this->putJson($url, ['active' => false]),
            $this->putJson($url, ['role_id' => $seller]),
            $this->deleteJson($url),
        ];

        // Un administrador inactivo no cuenta
        $otro = $this->usuario('Administrator', ['active' => false]);
        foreach ($intentos() as $r) {
            $r->assertStatus(422)->assertJsonPath('message', 'Debe quedar al menos un administrador activo.');
        }
        $this->assertTrue($this->admin->fresh()->active);
        $this->assertSame('Administrator', $this->admin->fresh()->role->name);
        $this->putJson($url, ['name' => 'Otro nombre'])->assertOk();

        $this->putJson("/api/users/{$otro->id}", ['active' => true])->assertOk();
        $this->putJson($url, ['active' => false])->assertOk();
        $this->deleteJson("/api/users/{$otro->id}")->assertStatus(422);
    }
}
