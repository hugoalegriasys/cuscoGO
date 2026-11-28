<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\UsuarioRepositoryInterface;
use App\Models\User;

final class UsuarioRepository implements UsuarioRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): User
    {
        return User::query()->create($datos);
    }

    public function buscarPorCorreo(string $correo): ?User
    {
        $usuario = User::query()
            ->where('email', mb_strtolower(trim($correo)))
            ->first();

        return $usuario instanceof User ? $usuario : null;
    }
}
