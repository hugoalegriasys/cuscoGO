<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de la tabla `resenas` (CUS-02).
 *
 * No contiene reglas de negocio: solo representa la fila. La validación vive
 * en RegistrarResenaRequest y ResenaService; la persistencia, en el
 * EloquentResenaRepository.
 */
class Resena extends Model
{
    // Permite utilizar Resena::factory() en las pruebas.
    use HasFactory;

    /**
     * Whitelist de asignación masiva: cualquier campo extra enviado por el
     * cliente (por ejemplo un sitio_id manipulado) se descarta en create().
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'sitio_id',
        'calificacion',
        'comentario',
    ];
}
