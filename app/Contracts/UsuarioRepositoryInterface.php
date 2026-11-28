<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

interface UsuarioRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function crear(array $datos): User;

    public function buscarPorCorreo(string $correo): ?User;
}
