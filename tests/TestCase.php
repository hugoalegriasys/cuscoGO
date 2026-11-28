<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param  array<string, mixed>  $atributos
     */
    protected function crearUsuario(string $rol, array $atributos = []): User
    {
        return User::factory()->create(array_merge(['role' => $rol], $atributos));
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    protected function autenticarComoAdmin(array $atributos = []): User
    {
        $usuario = $this->crearUsuario(User::ROL_ADMIN, $atributos);
        $this->autenticarEnTodosLosGuardias($usuario);

        return $usuario;
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    protected function autenticarComoTurista(array $atributos = []): User
    {
        $usuario = $this->crearUsuario(User::ROL_TURISTA, $atributos);
        $this->autenticarEnTodosLosGuardias($usuario);

        return $usuario;
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    protected function autenticarApiComoTurista(array $atributos = []): User
    {
        $usuario = $this->crearUsuario(User::ROL_TURISTA, $atributos);
        $this->autenticarEnTodosLosGuardias($usuario);

        return $usuario;
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    protected function autenticarApiComoAdmin(array $atributos = []): User
    {
        $usuario = $this->crearUsuario(User::ROL_ADMIN, $atributos);
        $this->autenticarEnTodosLosGuardias($usuario);

        return $usuario;
    }

    private function autenticarEnTodosLosGuardias(User $usuario): void
    {
        $this->actingAs($usuario);
        $this->app['auth']->guard('sanctum')->setUser($usuario);
    }
}
