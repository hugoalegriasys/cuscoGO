<?php

namespace App\Contracts;

use App\Models\Resena;

/**
 * Contrato de persistencia de CUS-02.
 *
 * ResenaService depende de esta interfaz y no de Eloquent: el binding en
 * AppServiceProvider resuelve EloquentResenaRepository en producción y las
 * pruebas unitarias pueden inyectar un mock sin tocar la lógica de negocio.
 */
interface ResenaRepository
{
    /**
     * Obtiene todas las calificaciones registradas (promedio global).
     *
     * @return array<int, int>
     */
    public function obtenerCalificaciones(): array;

    /**
     * Obtiene las calificaciones de un sitio específico (promedio por sitio).
     *
     * @return array<int, int>
     */
    public function obtenerCalificacionesPorSitio(int $sitioId): array;

    /**
     * Obtiene las reseñas de un sitio, de la más reciente a la más antigua.
     *
     * @return array<int, Resena>
     */
    public function obtenerPorSitio(int $sitioId): array;

    /**
     * Guarda una nueva reseña ya validada por el servicio.
     *
     * El autor es opcional por compatibilidad con las reseñas anónimas
     * históricas; en la ficha integral siempre se envía desde la sesión.
     *
     * @param  array{sitio_id: int, calificacion: int, comentario: string, user_id?: int|null}  $datos
     */
    public function guardar(array $datos): Resena;
}
