<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Sitio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AutenticacionApiFeatureTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function el_registro_api_crea_un_turista_y_devuelve_token(): void
    {
        $respuesta = $this->postJson(route('api.register'), [
            'name' => 'Turista API',
            'email' => 'api@cuscogo.test',
            'password' => 'Turista12345!',
            'password_confirmation' => 'Turista12345!',
        ]);

        $respuesta->assertCreated();
        $respuesta->assertJsonPath('exitoso', true);
        $respuesta->assertJsonPath('datos.usuario.rol', User::ROL_TURISTA);
        $respuesta->assertJsonStructure([
            'exitoso',
            'mensaje',
            'datos' => [
                'usuario' => ['id', 'nombre', 'correo', 'rol'],
                'token',
            ],
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'api@cuscogo.test',
            'role' => User::ROL_TURISTA,
        ]);
        $this->assertSame(1, PersonalAccessToken::query()->count());
    }

    #[Test]
    public function el_registro_api_rechaza_un_rol_enviado_por_el_cliente(): void
    {
        $respuesta = $this->postJson(route('api.register'), [
            'name' => 'Manipulador API',
            'email' => 'manipulador@cuscogo.test',
            'password' => 'Turista12345!',
            'password_confirmation' => 'Turista12345!',
            'role' => User::ROL_ADMIN,
        ]);

        $respuesta->assertUnprocessable();
        $respuesta->assertJsonPath('exitoso', false);
        $respuesta->assertJsonValidationErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'manipulador@cuscogo.test']);
    }

    #[Test]
    public function el_login_api_devuelve_token_para_credenciales_validas(): void
    {
        User::factory()->create([
            'email' => 'login@cuscogo.test',
            'password' => Hash::make('Turista12345!'),
            'role' => User::ROL_TURISTA,
        ]);

        $respuesta = $this->postJson(route('api.login'), [
            'email' => 'login@cuscogo.test',
            'password' => 'Turista12345!',
        ]);

        $respuesta->assertOk();
        $respuesta->assertJsonPath('exitoso', true);
        $respuesta->assertJsonStructure(['exitoso', 'mensaje', 'datos' => ['usuario', 'token']]);
    }

    #[Test]
    public function el_login_api_devuelve_401_con_credenciales_invalidas(): void
    {
        User::factory()->create([
            'email' => 'login@cuscogo.test',
            'password' => Hash::make('Turista12345!'),
            'role' => User::ROL_TURISTA,
        ]);

        $respuesta = $this->postJson(route('api.login'), [
            'email' => 'login@cuscogo.test',
            'password' => 'Incorrecta123!',
        ]);

        $respuesta->assertUnauthorized();
        $respuesta->assertJsonPath('exitoso', false);
        $respuesta->assertJsonPath('mensaje', 'Credenciales incorrectas.');
    }

    #[Test]
    public function me_devuelve_el_usuario_autenticado(): void
    {
        $usuario = $this->autenticarApiComoTurista(['email' => 'me@cuscogo.test']);

        $respuesta = $this->getJson(route('api.me'));

        $respuesta->assertOk();
        $respuesta->assertJsonPath('exitoso', true);
        $respuesta->assertJsonPath('datos.usuario.id', $usuario->id);
        $respuesta->assertJsonPath('datos.usuario.rol', User::ROL_TURISTA);
    }

    #[Test]
    public function logout_elimina_el_token_actual(): void
    {
        $usuario = User::factory()->create(['role' => User::ROL_TURISTA]);
        $token = $usuario->createToken('api')->plainTextToken;

        $respuesta = $this->withToken($token)->postJson(route('api.logout'));

        $respuesta->assertOk();
        $respuesta->assertJsonPath('exitoso', true);
        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    #[Test]
    public function las_rutas_api_protegidas_devuelven_401_sin_token(): void
    {
        $respuesta = $this->getJson(route('api.me'));

        $respuesta->assertUnauthorized();
        $respuesta->assertJsonPath('exitoso', false);
        $respuesta->assertJsonPath('mensaje', 'No autorizado.');

        $this->postJson(route('api.sitios.cercanos'), [
            'latitud' => -13.5167,
            'longitud' => -71.9781,
        ])->assertUnauthorized();
    }

    #[Test]
    public function un_turista_no_puede_consultar_telemetria_api(): void
    {
        $sitio = Sitio::factory()->create(['sensor_id' => 'MP-01']);
        $this->autenticarApiComoTurista();

        $respuesta = $this->getJson(route('api.sitios.telemetria', $sitio));

        $respuesta->assertForbidden();
        $respuesta->assertJsonPath('exitoso', false);
        $respuesta->assertJsonPath('mensaje', 'Acceso denegado.');
    }

    #[Test]
    public function un_admin_no_puede_usar_las_apis_de_turista(): void
    {
        $this->autenticarApiComoAdmin();

        $respuesta = $this->postJson(route('api.disponibilidad.evaluar'), [
            'hora_actual' => '10:00',
            'apertura' => '09:00',
            'cierre' => '17:00',
        ]);

        $respuesta->assertForbidden();
        $respuesta->assertJsonPath('exitoso', false);
        $respuesta->assertJsonPath('mensaje', 'Acceso denegado.');
    }
}
