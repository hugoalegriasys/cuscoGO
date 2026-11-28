<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\SiteSensorInterface;

/**
 * Sensor de demostración de CUS-01.
 *
 * Devuelve siempre los mismos pares capacidad/ocupación por slug para que la
 * API y Cypress sean reproducibles: 30 % Bajo, 65 % Moderado, 90 % y 85 % Alto
 * y 50 % Bajo en la frontera inclusiva.
 */
class SimulatedSiteSensor implements SiteSensorInterface
{
    // Slug del sitio => lectura fija; no consulta red ni base de datos.
    private const LECTURAS = [
        'plaza-de-armas' => ['capacidad' => 100, 'ocupacion' => 30],
        'qorikancha' => ['capacidad' => 100, 'ocupacion' => 65],
        'sacsayhuaman' => ['capacidad' => 100, 'ocupacion' => 90],
        'machu-picchu' => ['capacidad' => 100, 'ocupacion' => 85],
        'ollantaytambo' => ['capacidad' => 100, 'ocupacion' => 50],
    ];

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
        // Cualquier sitio no listado cae en 100/45 (Bajo) para no romper la pantalla.
        return self::LECTURAS[$sitioId] ?? ['capacidad' => 100, 'ocupacion' => 45];
    }
}
