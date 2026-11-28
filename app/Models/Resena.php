<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo de la tabla `resenas` (CUS-02 y ficha integral).
 *
 * No contiene reglas de negocio: solo representa la fila. La validación vive
 * en RegistrarResenaRequest y ResenaService; la persistencia, en el
 * EloquentResenaRepository. Las relaciones permiten mostrar el nombre del
 * visitante en la ficha sin consultas adicionales en la vista.
 */
class Resena extends Model
{
    // Permite utilizar Resena::factory() en las pruebas.
    use HasFactory;

    /**
     * Whitelist de asignación masiva: cualquier campo extra enviado por el
     * cliente (por ejemplo un sitio_id o user_id manipulado) se descarta en
     * create(). El usuario siempre se toma de la sesión en el controlador.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'sitio_id',
        'user_id',
        'calificacion',
        'comentario',
    ];

    /**
     * La calificación se guarda como entero para que el promedio no arrastre
     * cadenas y el rango 1..5 sea verificable en el servicio.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'calificacion' => 'integer',
            'sitio_id' => 'integer',
            'user_id' => 'integer',
        ];
    }

    /**
     * Autor de la reseña. Puede ser null en reseñas históricas de la ruta
     * numérica pública, por eso se usa belongsTo sin restricción.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Sitio operativo al que pertenece la reseña (nunca se fía del cliente).
     */
    public function sitio(): BelongsTo
    {
        return $this->belongsTo(Sitio::class, 'sitio_id');
    }
}
