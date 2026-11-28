<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;

interface AutenticacionServiceInterface
{
    /**
     * @param  array<string, mixed>  $datos
     */
    public function registrar(array $datos): User;

    public function intentar(string $correo, string $password, bool $recordar = false): bool;

    public function verificarCredenciales(string $correo, string $password): ?User;

    public function iniciarSesion(User $usuario): void;

    public function cerrarSesion(): void;

    public function usuarioAutenticado(): ?User;
}
