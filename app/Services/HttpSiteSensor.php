<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SiteSensorInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Adaptador HTTP de CUS-01.
 *
 * A diferencia del cliente de CUS-06, aquí el sensor devuelve capacidad y
 * ocupación juntas. Este adaptador solo traduce fallos de transporte o payload
 * a RuntimeException; los valores inconsistentes los rechaza AforoService.
 */
class HttpSiteSensor implements SiteSensorInterface
{
    // Caché por instancia: AforoService pide capacidad y ocupación en una sola petición HTTP.
    private array $lecturas = [];

    public function getCapacidad(string $sitioId): int
    {
        return $this->lectura($sitioId)['capacidad'];
    }

    public function getOcupacion(string $sitioId): int
    {
        return $this->lectura($sitioId)['ocupacion'];
    }

    private function lectura(string $sitioId): array
    {
        if (array_key_exists($sitioId, $this->lecturas)) {
            return $this->lecturas[$sitioId];
        }

        if (trim($sitioId) === '') {
            throw new RuntimeException('Sensor no disponible.');
        }

        try {
            // throw: false evita RequestException; los 5xx se traducen más abajo.
            $respuesta = Http::baseUrl((string) config('services.aforo_sensor.base_url'))
                ->acceptJson()
                ->timeout(3)
                ->retry(2, 200, throw: false)
                ->get("/sensores/{$sitioId}/lectura");
        } catch (ConnectionException|RequestException $exception) {
            throw new RuntimeException('Sensor no disponible.', 0, $exception);
        }

        // Cualquier respuesta distinta de 2xx significa que el sensor no respondió.
        if (! $respuesta->successful()) {
            throw new RuntimeException('Sensor no disponible.');
        }

        $datos = $respuesta->json();

        // Validamos tipo, no rango: 120, -5 y capacidad 0 deben llegar a AforoService (422).
        if (! is_array($datos)
            || ! array_key_exists('capacidad', $datos)
            || ! array_key_exists('ocupacion', $datos)
            || ! $this->esEntero($datos['capacidad'])
            || ! $this->esEntero($datos['ocupacion'])) {
            throw new RuntimeException('Sensor no disponible.');
        }

        return $this->lecturas[$sitioId] = [
            'capacidad' => (int) $datos['capacidad'],
            'ocupacion' => (int) $datos['ocupacion'],
        ];
    }

    private function esEntero(mixed $valor): bool
    {
        // Aceptamos enteros y cadenas con signo porque algunos sensores serializan "85" como texto.
        return is_int($valor) || (is_string($valor) && preg_match('/^[+-]?\d+$/', $valor) === 1);
    }
}
