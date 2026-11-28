<?php

namespace App\Services;

use App\Contracts\ResenaRepository;
use App\Models\Resena;
use InvalidArgumentException;

/**
 * Dominio de CUS-02: reglas de reseñas y cálculo de promedios.
 *
 * No conoce HTTP, CSRF ni Eloquent: depende únicamente del contrato
 * ResenaRepository, que se inyecta en el constructor (AppServiceProvider lo
 * resuelve a EloquentResenaRepository). Así las pruebas unitarias sustituyen
 * la persistencia con un mock y el servicio sigue siendo reutilizable.
 */
class ResenaService
{
    /**
     * Recibe el repositorio de reseñas como dependencia (inversión de control).
     */
    public function __construct(
        private ResenaRepository $resenaRepository
    ) {
    }

    /**
     * Valida que la calificación esté entre 1 y 5, ambos inclusivos.
     *
     * Es la segunda barrera defensiva: aunque el FormRequest ya aplicó
     * 'integer' y 'between:1,5', aquí se protege cualquier llamada directa al
     * servicio (por ejemplo, desde otra historia o desde un job).
     */
    public function validarCalificacion(int $calificacion): bool
    {
        if ($calificacion < 1 || $calificacion > 5) {
            return false;
        }

        return true;
    }

    /**
     * Valida que el comentario no esté vacío ni formado solo por espacios.
     *
     * trim() elimina espacios, tabuladores y saltos de línea en los bordes;
     * un texto como "   " se rechaza aunque el FormRequest lo hubiera dejado
     * pasar como cadena no vacía (defensa en profundidad).
     */
    public function validarComentario(string $comentario): bool
    {
        return trim($comentario) !== '';
    }

    /**
     * Promedio global de todas las calificaciones (sin redondear).
     *
     * Devuelve 0.0 cuando no hay reseñas para evitar una división por cero;
     * se conserva en la API del servicio por compatibilidad con las pruebas
     * unitarias históricas. La pantalla usa calcularPromedioPorSitio().
     */
    public function calcularPromedioCalificaciones(): float
    {
        $calificaciones = $this->resenaRepository->obtenerCalificaciones();

        if (count($calificaciones) === 0) {
            return 0.0;
        }

        return array_sum($calificaciones) / count($calificaciones);
    }

    /**
     * CUS-02: registra una reseña de un sitio.
     *
     * Vuelve a validar las reglas de negocio aunque el controlador ya lo haya
     * hecho (defensa en profundidad). El sitio_id se recibe como argumento
     * separado, nunca dentro del array masivo, para que el cliente no pueda
     * decidir a qué sitio pertenece la reseña (CS-01). El comentario se guarda
     * recortado con trim(); el contenido se escapa al pintarse en Blade (CS-02).
     * El cuarto argumento es opcional: cuando la ficha integral exige login,
     * el controlador pasa auth()->id() para atribuir la reseña al visitante.
     *
     * @throws InvalidArgumentException cuando la calificación o el comentario son inválidos
     */
    public function registrarResena(
        int $sitioId,
        int $calificacion,
        string $comentario,
        ?int $userId = null,
    ): Resena {
        if (! $this->validarCalificacion($calificacion)) {
            throw new InvalidArgumentException('La calificación debe estar entre 1 y 5.');
        }

        if (! $this->validarComentario($comentario)) {
            throw new InvalidArgumentException('El comentario no puede estar vacío.');
        }

        /*
         * Flujo unificado: el autor llega como argumento separado desde la
         * sesión (auth()->id()). Es opcional para no romper la ruta numérica
         * histórica de CUS-02, que admite reseñas de visitantes anónimos.
         */
        $datos = [
            'sitio_id' => $sitioId,
            'calificacion' => $calificacion,
            'comentario' => trim($comentario),
        ];

        if ($userId !== null) {
            $datos['user_id'] = $userId;
        }

        return $this->resenaRepository->guardar($datos);
    }

    /**
     * Obtiene las reseñas de un sitio, de la más reciente a la más antigua,
     * delegando el orden al repositorio (latest()).
     *
     * @return array<int, Resena>
     */
    public function obtenerResenasPorSitio(int $sitioId): array
    {
        return $this->resenaRepository->obtenerPorSitio($sitioId);
    }

    /**
     * CUS-02: calcula el promedio de un sitio, redondeado a 1 decimal.
     *
     * Filtra por sitio_id antes de sumar: las reseñas de otros sitios no
     * alteran la calificación mostrada. Sin reseñas devuelve 0.0, que la
     * vista formatea como "0.0 / 5" (caso de estado vacío).
     */
    public function calcularPromedioPorSitio(int $sitioId): float
    {
        $calificaciones = $this->resenaRepository->obtenerCalificacionesPorSitio($sitioId);

        if (count($calificaciones) === 0) {
            return 0.0;
        }

        return round(array_sum($calificaciones) / count($calificaciones), 1);
    }
}
