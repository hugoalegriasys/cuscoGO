<?php

namespace App\Services;

use App\Contracts\ResenaRepository;
use App\Models\Resena;
use InvalidArgumentException;

class ResenaService
{
    // Recibe el repositorio de reseñas como dependencia.
    public function __construct(
        private ResenaRepository $resenaRepository
    ) {
    }

    // Valida que la calificación esté entre 1 y 5.
    public function validarCalificacion(int $calificacion): bool
    {
        if ($calificacion < 1 || $calificacion > 5) {
            return false;
        }

        return true;
    }

    // Valida que el comentario no esté vacío.
    public function validarComentario(string $comentario): bool
    {
        return trim($comentario) !== '';
    }

    // Obtiene las calificaciones y calcula su promedio.
    public function calcularPromedioCalificaciones(): float
    {
        $calificaciones = $this->resenaRepository->obtenerCalificaciones();

        if (count($calificaciones) === 0) {
            return 0.0;
        }

        return array_sum($calificaciones) / count($calificaciones);
    }

    // CUS-04: registra una reseña de un sitio. Vuelve a validar las reglas
    // de negocio aunque el controlador ya lo haya hecho (defensa en profundidad).
    public function registrarResena(int $sitioId, int $calificacion, string $comentario): Resena
    {
        if (! $this->validarCalificacion($calificacion)) {
            throw new InvalidArgumentException('La calificación debe estar entre 1 y 5.');
        }

        if (! $this->validarComentario($comentario)) {
            throw new InvalidArgumentException('El comentario no puede estar vacío.');
        }

        return $this->resenaRepository->guardar([
            'sitio_id' => $sitioId,
            'calificacion' => $calificacion,
            'comentario' => trim($comentario),
        ]);
    }

    // CUS-04: obtiene las reseñas de un sitio.
    public function obtenerResenasPorSitio(int $sitioId): array
    {
        return $this->resenaRepository->obtenerPorSitio($sitioId);
    }

    // CUS-04: calcula el promedio de un sitio, redondeado a 1 decimal.
    public function calcularPromedioPorSitio(int $sitioId): float
    {
        $calificaciones = $this->resenaRepository->obtenerCalificacionesPorSitio($sitioId);

        if (count($calificaciones) === 0) {
            return 0.0;
        }

        return round(array_sum($calificaciones) / count($calificaciones), 1);
    }
}