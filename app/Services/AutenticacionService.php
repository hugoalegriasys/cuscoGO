<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AutenticacionServiceInterface;
use App\Contracts\UsuarioRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Hashing\Hasher;

final class AutenticacionService implements AutenticacionServiceInterface
{
    public function __construct(
        private readonly StatefulGuard $guard,
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly Hasher $hasher,
    ) {}

    public function registrar(array $datos): User
    {
        /*
         * El rol nunca se toma del cliente: incluso si un FormRequest ya lo
         * rechaza con `prohibited`, el servicio garantiza la regla de negocio.
         */
        return $this->usuarios->crear([
            'name' => trim((string) $datos['name']),
            'email' => mb_strtolower(trim((string) $datos['email'])),
            'password' => (string) $datos['password'],
            'role' => User::ROL_TURISTA,
        ]);
    }

    public function intentar(string $correo, string $password, bool $recordar = false): bool
    {
        return $this->guard->attempt([
            'email' => mb_strtolower(trim($correo)),
            'password' => $password,
        ], $recordar);
    }

    public function verificarCredenciales(string $correo, string $password): ?User
    {
        $usuario = $this->usuarios->buscarPorCorreo($correo);

        if (! $usuario instanceof User) {
            return null;
        }

        return $this->hasher->check($password, (string) $usuario->getAuthPassword())
            ? $usuario
            : null;
    }

    public function iniciarSesion(User $usuario): void
    {
        $this->guard->login($usuario);
    }

    public function cerrarSesion(): void
    {
        $this->guard->logout();
    }

    public function usuarioAutenticado(): ?User
    {
        $usuario = $this->guard->user();

        return $usuario instanceof User ? $usuario : null;
    }
}
