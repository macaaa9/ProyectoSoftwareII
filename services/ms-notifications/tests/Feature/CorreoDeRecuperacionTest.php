<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/** Correo de recuperación de contraseña, a solicitud de ms-identity (RF08). */
class CorreoDeRecuperacionTest extends TestCase
{
    use RefreshDatabase;

    private const DATOS = ['user_id' => 3, 'email' => 'ana@papiers.test', 'name' => 'Ana <b>Ruiz</b>', 'code' => 'ABCD-2345', 'minutes' => 30];

    public function test_envia_el_codigo_y_no_lo_guarda(): void
    {
        Mail::fake();

        $this->postJson('/api/emails/password-reset', self::DATOS)->assertCreated();

        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $m) {
            $m->assertHasTo('ana@papiers.test')->assertSeeInHtml('ABCD-2345')->assertSeeInText('ABCD-2345');
            $m->assertDontSeeInHtml('<b>Ruiz</b>', false);

            return true;
        });

        $n = Notification::sole();
        $this->assertSame(['password_reset', 'sent', 3], [$n->type, $n->status, $n->user_id]);
        $this->assertStringNotContainsString('ABCD', $this->getJson('/api/notifications')->getContent());
    }

    public function test_si_el_servidor_de_correo_falla_queda_registrado(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('sin conexión'));

        $this->postJson('/api/emails/password-reset', self::DATOS)->assertStatus(502);
        $this->assertSame('failed', Notification::sole()->status);
    }

    public function test_exige_todos_los_datos(): void
    {
        $this->postJson('/api/emails/password-reset', [])->assertStatus(422);
        $this->assertSame(0, Notification::count());
    }
}
