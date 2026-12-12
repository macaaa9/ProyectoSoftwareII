<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Sin sesión iniciada solo se puede llegar al login. */
class AccesoSinSesionTest extends TestCase
{
    public function test_sin_sesion_se_redirige_al_login(): void
    {
        $this->get('/')->assertRedirect(route('dashboard'));

        foreach (['/dashboard', '/products', '/bodegas', '/users'] as $ruta) {
            $this->get($ruta)->assertRedirect(route('login'));
        }
        $this->withoutVite()->get('/login')->assertOk();
    }
}
