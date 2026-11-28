<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Primera barrera defensiva de CUS-02 (Registrar reseña).
 *
 * Laravel ejecuta este FormRequest antes del controlador: si la petición es
 * inválida, redirige atrás con errores en sesión (422 para peticiones JSON/API)
 * y el servicio de dominio nunca llega a ejecutarse. Es la defensa contra
 * datos manipulados fuera del formulario (CS-01 de OWASP ZAP).
 */
class RegistrarResenaRequest extends FormRequest
{
    /**
     * La publicación de reseñas es pública: no hay login ni autorización.
     * El control de abuso se hace con throttle:10,1 en la ruta, no aquí.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Reglas aplicadas al payload antes de cualquier escritura en BD.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            /*
             * required: no puede faltar; integer: rechaza decimales como 4.5
             * (que antes se guardaban como 4) y textos como "cinco";
             * between:1,5: acota el rango y descarta 0, -1 y 10 (CS-01).
             */
            'calificacion' => ['required', 'integer', 'between:1,5'],
            /*
             * required + string exigen texto no vacío (ConvertEmptyStringsToNull
             * convierte '' en null); max:500 evita comentarios gigantes y
             * cargas útiles pensadas para saturar la base de datos.
             * El caso "solo espacios" se cierra en ResenaService con trim().
             */
            'comentario' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * Mensajes literales mostrados por la vista en data-cy="resena-errores".
     *
     * @return array<string, string>
     */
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
