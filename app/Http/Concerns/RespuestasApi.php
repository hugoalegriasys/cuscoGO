<?php

declare(strict_types=1);

namespace App\Http\Concerns;

use Illuminate\Http\JsonResponse;

/**
 * Envelope único para las respuestas JSON de la API (CUS-07).
 *
 * $legado conserva transitoriamente las claves usadas por clientes y pruebas
 * anteriores mientras el frontend migra al contrato {exitoso, mensaje, datos}.
 */
trait RespuestasApi
{
    /**
     * @param  array<string, mixed>  $datos
     * @param  array<string, mixed>  $legado
     */
    protected function respuestaExitosa(
        array $datos,
        string $mensaje = 'Operación exitosa.',
        int $codigo = 200,
        array $legado = [],
    ): JsonResponse {
        return response()->json(array_merge([
            'exitoso' => true,
            'mensaje' => $mensaje,
            'datos' => $datos,
        ], $legado), $codigo, [], JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * @param  array<string, mixed>  $errores
     * @param  array<string, mixed>  $legado
     */
    protected function respuestaFallida(
        string $mensaje,
        array $errores = [],
        int $codigo = 422,
        array $legado = [],
    ): JsonResponse {
        return response()->json(array_merge([
            'exitoso' => false,
            'mensaje' => $mensaje,
            'errores' => $errores,
        ], $legado), $codigo);
    }
}
