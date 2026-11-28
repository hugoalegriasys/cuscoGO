<?php

namespace App\Repositories;

use App\Contracts\ResenaRepository;
use App\Models\Resena;

/**
 * Implementación Eloquent del contrato ResenaRepository (CUS-02).
 *
 * Es el único lugar que habla con la tabla `resenas`. El servicio depende de
 * ResenaRepository, no de esta clase: cambiar de ORM o sustituir la BD en
 * pruebas no obliga a tocar las reglas de negocio. AppServiceProvider hace el
 * binding interfaz → implementación.
 */
class EloquentResenaRepository implements ResenaRepository
{
    /**
     * Todas las calificaciones de la tabla, convertidas a int.
     *
     * @return array<int, int>
     */
    public function obtenerCalificaciones(): array
    {
        return Resena::query()->pluck('calificacion')->map(fn ($c) => (int) $c)->all();
    }

    /**
     * Calificaciones de un sitio: el filtro por sitio_id es la base del
     * promedio por sitio; evita mezclar reseñas de Qorikancha con las de otro.
     *
     * @return array<int, int>
     */
    public function obtenerCalificacionesPorSitio(int $sitioId): array
    {
        return Resena::query()
            ->where('sitio_id', $sitioId)
            ->pluck('calificacion')
            ->map(fn ($c) => (int) $c)
            ->all();
    }

    /**
     * Reseñas de un sitio ordenadas por fecha descendente (latest()).
     *
     * @return array<int, Resena>
     */
    public function obtenerPorSitio(int $sitioId): array
    {
        /*
         * with('usuario') evita una consulta por reseña al mostrar el nombre
         * del autor en la ficha integral; con withTrashed implícito no hace
         * falta porque la relación es nullable para reseñas históricas.
         */
        return Resena::query()
            ->with('usuario')
            ->where('sitio_id', $sitioId)
            ->latest()
            ->get()
            ->all();
    }

    /**
     * Inserta una reseña con los datos ya validados y saneados por el servicio.
     *
     * Los campos se limitan a los del $fillable del modelo; un sitio_id
     * manipulado por el cliente no entra aquí porque el controlador construye
     * el array a partir de la URL (CS-01).
     *
     * @param  array{sitio_id: int, calificacion: int, comentario: string, user_id?: int|null}  $datos
     */
    public function guardar(array $datos): Resena
    {
        return Resena::query()->create($datos);
    }
}
