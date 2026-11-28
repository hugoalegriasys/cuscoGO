<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Contracts\SiteSensorInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConsultarTransporteDesdeRequest;
use App\Models\Sitio;
use App\Services\AforoService;
use App\Services\TransporteDesdeUbicacionService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

/**
 * Datos dinámicos de la ficha integral.
 *
 * Son rutas públicas de solo lectura: complementan (no reemplazan) la API
 * autenticada de CUS-05/CUS-06. El aforo usa el proveedor de CUS-01 y el
 * transporte compone CUS-05 con las tarifas de CUS-06.
 */
final class SitioUnificadoController extends Controller
{
    public function __construct(
        private readonly AforoService $aforoService,
        private readonly SiteSensorInterface $sensor,
        private readonly TransporteDesdeUbicacionService $transporteDesde,
    ) {}

    /**
     * Nivel, porcentaje y estado del sensor para la ficha del sitio.
     */
    public function aforo(Sitio $sitio): JsonResponse
    {
        try {
            $nivel = $this->aforoService->calcularNivelAforo((string) $sitio->slug);
            $capacidad = $this->sensor->getCapacidad((string) $sitio->slug);
            $ocupacion = $this->sensor->getOcupacion((string) $sitio->slug);
            $porcentaje = $capacidad > 0 ? (int) round($ocupacion / $capacidad * 100) : 0;
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'status' => 'ok',
            'sitio_id' => (int) $sitio->id,
            'slug' => (string) $sitio->slug,
            'nivel_aforo' => $nivel,
            'porcentaje' => $porcentaje,
            'ocupacion' => $ocupacion,
            'capacidad' => $capacidad,
            'sensor_id' => $sitio->sensor_id,
            'estado_sensor' => $sitio->sensor_id ? 'activo' : 'sin_sensor',
            'origen' => 'sensor CUS-01',
            'actualizado_en' => now()->toIso8601String(),
        ]);
    }

    /**
     * Opciones de transporte desde la ubicación enviada por el navegador.
     */
    public function transporte(Sitio $sitio, ConsultarTransporteDesdeRequest $request): JsonResponse
    {
        $datos = $request->validated();

        try {
            $resultado = $this->transporteDesde->calcular(
                $sitio,
                (float) $datos['latitud'],
                (float) $datos['longitud'],
                (int) ($datos['pasajeros'] ?? 1),
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'status' => 'ok',
            'data' => $resultado,
        ]);
    }
}
