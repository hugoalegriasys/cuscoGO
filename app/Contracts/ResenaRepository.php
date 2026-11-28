<?php

namespace App\Contracts;

use App\Models\Resena;

// Define qué métodos debe tener cualquier repositorio de reseñas.
interface ResenaRepository
{
    // Obtiene todas las calificaciones registradas.
    public function obtenerCalificaciones(): array;

    // Obtiene las calificaciones de un sitio específico.
    public function obtenerCalificacionesPorSitio(int $sitioId): array;

    // Obtiene las reseñas de un sitio, de la más reciente a la más antigua.
    public function obtenerPorSitio(int $sitioId): array;

    // Guarda una nueva reseña.
    public function guardar(array $datos): Resena;
}