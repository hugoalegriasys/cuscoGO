<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\CercaniaServiceInterface;
use App\Contracts\TransporteServiceInterface;
use App\Models\Sitio;
use InvalidArgumentException;

/**
 * Sugerencia de transporte desde la ubicación actual del viajero.
 *
 * No sustituye a CUS-05 ni a CUS-06: compone ambos servicios existentes.
 * CercaniaService entrega la distancia real (Haversine) y TransporteService
 * las tarifas de referencia; aquí solo se aplica un factor de ajuste por
 * distancia para que la sugerencia cambie cuando el viajero se mueve.
 */
final class TransporteDesdeUbicacionService
{
    public function __construct(
        private readonly CercaniaServiceInterface $cercaniaService,
        private readonly TransporteServiceInterface $transporteService,
    ) {}

    /**
     * Calcula opciones de transporte hacia el sitio desde unas coordenadas.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException si las coordenadas o el sitio son inválidos
     */
    public function calcular(Sitio $sitio, float $latitud, float $longitud, int $pasajeros = 1): array
    {
        if (! $this->cercaniaService->validarCoordenadas($latitud, $longitud)) {
            throw new InvalidArgumentException('Las coordenadas del viajero no son válidas.');
        }

        if ($sitio->latitud === null || $sitio->longitud === null) {
            throw new InvalidArgumentException('El sitio todavía no tiene coordenadas registradas.');
        }

        $distanciaKm = $this->cercaniaService->calcularDistanciaKm(
            $latitud,
            $longitud,
            (float) $sitio->latitud,
            (float) $sitio->longitud,
        );

        $opciones = [];
        foreach ($this->transporteService->obtenerServiciosReferencia() as $servicio) {
            /*
             * Ajuste acotado entre 0.5x y 2x: evita que un GPS ruidoso en la
             * plaza produzca costos absurdos, pero sigue reflejando distancia.
             */
            $factor = max(0.5, min(2.0, max($distanciaKm, 1.0) / 20.0));
            $precioAjustado = round($servicio['precio_unitario'] * $factor, 2);

            $opciones[] = [
                'nombre' => $servicio['nombre'],
                'descripcion' => $servicio['descripcion'],
                'tipo_servicio' => $servicio['tipo_servicio'],
                'precio_unitario' => $precioAjustado,
                'costo_total' => $this->transporteService->calcularCostoTransporte(
                    $servicio['tipo_servicio'],
                    $pasajeros,
                    $precioAjustado,
                ),
            ];
        }

        return [
            'sitio_id' => (int) $sitio->id,
            'sitio' => (string) $sitio->nombre,
            'distancia_km' => round($distanciaKm, 2),
            'pasajeros' => $pasajeros,
            'moneda' => 'PEN',
            'opciones' => $opciones,
        ];
    }
}
