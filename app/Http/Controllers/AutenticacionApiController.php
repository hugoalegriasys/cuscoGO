<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\AutenticacionServiceInterface;
use App\Http\Concerns\RespuestasApi;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

final class AutenticacionApiController extends Controller
{
    use RespuestasApi;

    public function __construct(
        private readonly AutenticacionServiceInterface $autenticacion,
    ) {}

    public function registrar(RegisterRequest $request): JsonResponse
    {
        $usuario = $this->autenticacion->registrar($request->validated());
        $token = $usuario->createToken('api')->plainTextToken;

        return $this->respuestaExitosa([
            'usuario' => $this->datosUsuario($usuario),
            'token' => $token,
        ], 'Cuenta turista creada correctamente.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $datos = $request->validated();

        $usuario = $this->autenticacion->verificarCredenciales(
            (string) $datos['email'],
            (string) $datos['password'],
        );

        if (! $usuario instanceof User) {
            return $this->respuestaFallida('Credenciales incorrectas.', [], 401);
        }

        return $this->respuestaExitosa([
            'usuario' => $this->datosUsuario($usuario),
            'token' => $usuario->createToken('api')->plainTextToken,
        ], 'Inicio de sesión correcto.');
    }

    public function me(Request $request): JsonResponse
    {
        $usuario = $request->user();

        if (! $usuario instanceof User) {
            return $this->respuestaFallida('No autorizado.', [], 401);
        }

        return $this->respuestaExitosa([
            'usuario' => $this->datosUsuario($usuario),
        ], 'Usuario autenticado.');
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return $this->respuestaExitosa([], 'Sesión API cerrada correctamente.');
    }

    /**
     * @return array{id: int, nombre: string, correo: string, rol: string}
     */
    private function datosUsuario(User $usuario): array
    {
        return [
            'id' => (int) $usuario->id,
            'nombre' => (string) $usuario->name,
            'correo' => (string) $usuario->email,
            'rol' => (string) $usuario->role,
        ];
    }
}
