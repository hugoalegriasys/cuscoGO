<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Contracts\AutenticacionServiceInterface;
use App\Contracts\UsuarioRepositoryInterface;
use App\Models\User;
use App\Services\AutenticacionService;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Hashing\Hasher;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AutenticacionServiceTest extends TestCase
{
    #[Test]
    public function el_registro_fuerza_el_rol_turista_y_normaliza_el_correo(): void
    {
        // Given: el repositorio captura los datos que recibe el servicio.
        $guard = $this->createMock(StatefulGuard::class);
        $hasher = $this->createMock(Hasher::class);
        $repositorio = $this->createMock(UsuarioRepositoryInterface::class);
        $esperado = User::factory()->make(['email' => 'turista@cuscogo.test', 'role' => User::ROL_TURISTA]);

        $repositorio->expects($this->once())
            ->method('crear')
            ->with($this->callback(static function (array $datos): bool {
                return $datos['name'] === 'Turista Demo'
                    && $datos['email'] === 'turista@cuscogo.test'
                    && $datos['password'] === 'Secreto123!'
                    && $datos['role'] === User::ROL_TURISTA;
            }))
            ->willReturn($esperado);

        $servicio = new AutenticacionService($guard, $repositorio, $hasher);

        // When: el cliente intenta registrarse con correo en mayúsculas y rol admin.
        $usuario = $servicio->registrar([
            'name' => '  Turista Demo ',
            'email' => '  TURISTA@CUSCOGO.TEST ',
            'password' => 'Secreto123!',
            'role' => User::ROL_ADMIN,
        ]);

        // Then: se crea con el rol forzado y el correo normalizado.
        $this->assertSame(User::ROL_TURISTA, $usuario->role);
        $this->assertSame('turista@cuscogo.test', $usuario->email);
    }

    #[Test]
    public function intentar_normaliza_el_correo_y_respeta_recordar_sesion(): void
    {
        // Given: un guard simulado que verifica los argumentos exactos.
        $guard = $this->createMock(StatefulGuard::class);
        $guard->expects($this->once())
            ->method('attempt')
            ->with([
                'email' => 'turista@cuscogo.test',
                'password' => 'Secreto123!',
            ], true)
            ->willReturn(true);

        $repositorio = $this->createMock(UsuarioRepositoryInterface::class);
        $hasher = $this->createMock(Hasher::class);
        $servicio = new AutenticacionService($guard, $repositorio, $hasher);

        // When: se intenta iniciar sesión con espacios y mayúsculas.
        $resultado = $servicio->intentar(' TURISTA@CUSCOGO.TEST ', 'Secreto123!', true);

        // Then: el guard devolvió éxito.
        $this->assertTrue($resultado);
    }

    #[Test]
    public function verificar_credenciales_devuelve_usuario_solo_si_el_hash_coincide(): void
    {
        // Given: usuario persistido, repositorio que lo encuentra y hasher que valida.
        $usuario = User::factory()->make(['email' => 'turista@cuscogo.test']);
        $guard = $this->createMock(StatefulGuard::class);
        $repositorio = $this->createMock(UsuarioRepositoryInterface::class);
        $repositorio->method('buscarPorCorreo')->with('turista@cuscogo.test')->willReturn($usuario);

        $hasher = $this->createMock(Hasher::class);
        $hasher->expects($this->once())->method('check')->with('Secreto123!', $usuario->getAuthPassword())->willReturn(true);

        $servicio = new AutenticacionService($guard, $repositorio, $hasher);

        // When: se verifican las credenciales.
        $resultado = $servicio->verificarCredenciales('turista@cuscogo.test', 'Secreto123!');

        // Then: se devuelve el usuario autenticable.
        $this->assertSame($usuario, $resultado);
    }

    #[Test]
    public function el_servicio_implementa_el_contrato_de_autenticacion(): void
    {
        $this->assertInstanceOf(AutenticacionServiceInterface::class, new AutenticacionService(
            $this->createMock(StatefulGuard::class),
            $this->createMock(UsuarioRepositoryInterface::class),
            $this->createMock(Hasher::class),
        ));
    }
}
