<?php

namespace App\Repositories;

use App\Contracts\ResenaRepository;
use App\Models\Resena;

// Implementación del repositorio de reseñas usando Eloquent (base de datos).
class EloquentResenaRepository implements ResenaRepository
{
    public function obtenerCalificaciones(): array
    {
        return Resena::query()->pluck('calificacion')->map(fn ($c) => (int) $c)->all();
    }

    public function obtenerCalificacionesPorSitio(int $sitioId): array
    {
        return Resena::query()
            ->where('sitio_id', $sitioId)
            ->pluck('calificacion')
            ->map(fn ($c) => (int) $c)
            ->all();
    }

    public function obtenerPorSitio(int $sitioId): array
    {
        return Resena::query()
            ->where('sitio_id', $sitioId)
            ->latest()
            ->get()
            ->all();
    }

    public function guardar(array $datos): Resena
    {
        return Resena::query()->create($datos);
    }
}