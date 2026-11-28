<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// CUS-04: valida en el servidor los datos de una reseña antes de guardarla.
class RegistrarResenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // integer rechaza decimales como 4.5 y textos como "cinco".
            'calificacion' => ['required', 'integer', 'between:1,5'],
            // max:500 evita comentarios gigantes.
            'comentario' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'calificacion.required' => 'La calificación es obligatoria.',
            'calificacion.integer' => 'La calificación debe ser un número entero entre 1 y 5.',
            'calificacion.between' => 'La calificación debe estar entre 1 y 5.',
            'comentario.required' => 'El comentario no puede estar vacío.',
            'comentario.string' => 'El comentario debe ser texto.',
            'comentario.max' => 'El comentario no debe superar los 500 caracteres.',
        ];
    }
}