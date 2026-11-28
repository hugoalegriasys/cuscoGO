<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Datos necesarios para estimar el transporte desde la ubicación del viajero.
 *
 * El formulario de la ficha envía latitud/longitud leídas de localStorage (o
 * de geolocalización) y la cantidad de pasajeros. Se valida en servidor para
 * que un cliente manipulado no pueda inyectar coordenadas imposibles.
 */
final class ConsultarTransporteDesdeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
            'pasajeros' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'latitud.required' => 'La latitud es obligatoria.',
            'latitud.between' => 'La latitud debe estar entre -90 y 90.',
            'longitud.required' => 'La longitud es obligatoria.',
            'longitud.between' => 'La longitud debe estar entre -180 y 180.',
            'pasajeros.min' => 'Debe indicar al menos un pasajero.',
            'pasajeros.max' => 'El máximo es 20 pasajeros por consulta.',
        ];
    }
}
