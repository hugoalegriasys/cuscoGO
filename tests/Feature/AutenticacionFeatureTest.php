<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AutenticacionFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    #[Test]
    public function muestra_el_formulario_de_login_con_csrf_y_data_cy(): void
    {
        $respuesta = $this->get(route('login'));

        $respuesta->assertOk();
        $respuesta->assertViewIs('auth.login');
        $respuesta->assertSee('data-cy="login-form"', false);
        $respuesta->assertSee('name="_token"', false);
        $respuesta->assertHeader('X-Content-Type-Options', 'nosniff');
        $respuesta->assertHeader('X-Frame-Options', 'DENY');
    }

    #[Test]
    public function muestra_el_formulario_de_registro_sin_campo_de_rol(): void
    {
        $respuesta = $this->get(route('register'));

        $respuesta->assertOk();
        $respuesta->assertViewIs('auth.register');
        $respuesta->assertSee('data-cy="register-form"', false);
        $respuesta->assertSee('name="password_confirmation"', false);
        $respuesta->assertDontSee('name="role"', false);
    }

    #[Test]
    public function registra_un_turista_y_lo_redirige_a_disponibilidad(): void
    {
        $respuesta = $this->post(route('register.store'), [
            'name' => 'Turista Nuevo',
            'email' => 'nuevo@cuscogo.test',
            'password' => 'Turista12345!',
            'password_confirmation' => 'Turista12345!',
        ]);

        $respuesta->assertRedirect(route('sitios.disponibilidad.index'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'nuevo@cuscogo.test',
            'role' => User::ROL_TURISTA,
        ]);
    }

    #[Test]
    public function rechaza_un_intento_de_registro_con_rol_admin(): void
    {
        $respuesta = $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Usuario Manipulador',
                'email' => 'manipulador@cuscogo.test',
                'password' => 'Turista12345!',
                'password_confirmation' => 'Turista12345!',
                'role' => User::ROL_ADMIN,
            ]);

        $respuesta->assertRedirect(route('register'));
        $respuesta->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'manipulador@cuscogo.test']);
    }

    #[Test]
    public function autentica_un_admin_y_lo_redirige_al_catalogo(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@cuscogo.test',
            'password' => Hash::make('Admin12345!'),
            'role' => User::ROL_ADMIN,
        ]);

        $respuesta = $this->post(route('login.store'), [
            'email' => 'admin@cuscogo.test',
            'password' => 'Admin12345!',
        ]);

        $respuesta->assertRedirect(route('sitios.index'));
        $this->assertAuthenticatedAs($admin);
    }

    #[Test]
    public function rechaza_credenciales_incorrectas(): void
    {
        User::factory()->create([
            'email' => 'turista@cuscogo.test',
            'password' => Hash::make('Turista12345!'),
            'role' => User::ROL_TURISTA,
        ]);

        $respuesta = $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'turista@cuscogo.test',
                'password' => 'Incorrecta123!',
            ]);

        $respuesta->assertRedirect(route('login'));
        $respuesta->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    #[Test]
    public function cierra_la_sesion_web(): void
    {
        $usuario = $this->autenticarComoTurista();

        $respuesta = $this->post(route('logout'));

        $respuesta->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($usuario->id, auth()->id());
    }

    #[Test]
    public function protege_las_rutas_segun_el_rol(): void
    {
        $this->get(route('sitios.disponibilidad.index'))->assertRedirect(route('login'));

        $admin = $this->autenticarComoAdmin();
        $this->get(route('sitios.disponibilidad.index'))->assertForbidden();

        $turista = $this->autenticarComoTurista();
        $this->get(route('sitios.index'))->assertForbidden();

        $this->assertSame(User::ROL_ADMIN, $admin->role);
        $this->assertSame(User::ROL_TURISTA, $turista->role);
    }
}
