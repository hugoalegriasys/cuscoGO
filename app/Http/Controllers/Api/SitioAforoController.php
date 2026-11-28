<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AforoService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use RuntimeException;

/**
 * Frontera HTTP de CUS-01.
 *
 * La regla de negocio sigue en AforoService; aquí solo convertimos sus
 * excepciones en códigos de respuesta y respetamos el contrato JSON acordado.
 */
class SitioAforoController extends Controller
{
    public function __construct(private AforoService $aforoService) {}

    public function show(string $sitioId): JsonResponse
    {
        try {
            $nivel = $this->aforoService->calcularNivelAforo($sitioId);

            // Contrato de éxito: el slug solicitado y el nivel calculado.
            return response()->json([
                'sitio_id' => $sitioId,
                'nivel_aforo' => $nivel,
            ]);
        } catch (InvalidArgumentException $exception) {
            // Lectura inconsistente (capacidad 0, ocupación negativa o > capacidad): 422.
            return response()->json([
                'mensaje' => $exception->getMessage(),
            ], 422);
        } catch (RuntimeException $exception) {
            // Caída del sensor o payload inválido: 503 con el mismo mensaje de dominio.
            return response()->json([
                'mensaje' => $exception->getMessage(),
            ], 503);
        }
    }
}
