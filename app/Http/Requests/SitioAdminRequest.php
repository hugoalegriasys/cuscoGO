<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación del formulario administrativo de sitios del flujo unificado.
 *
 * El slug se valida como texto semántico para que encaje con la ruta pública
 * /sitios/{sitio:slug}. El user_id y el sensor nunca se reciben aquí: el
 * primero no aplica y el segundo se considera metadata operativa de CUS-01.
 */
final class SitioAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $parametro = $this->route('sitioAdmin');
        $sitioId = is_object($parametro) && method_exists($parametro, 'getKey')
            ? $parametro->getKey()
            : $parametro;

        return [
            'nombre' => ['required', 'string', 'max:150', Rule::unique('sitios', 'nombre')->ignore($sitioId)],
            'slug' => [
                'required',
                'string',
                'max:150',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('sitios', 'slug')->ignore($sitioId),
            ],
            'categoria' => ['required', 'string', 'max:80'],
            'ubicacion' => ['nullable', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'historia' => ['nullable', 'string', 'max:5000'],
            'latitud' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud' => ['nullable', 'numeric', 'between:-180,180'],
            'sensor_id' => ['nullable', 'string', 'max:50'],
            'capacidad' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'activo' => ['nullable', 'boolean'],
            'imagen' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del sitio es obligatorio.',
            'nombre.unique' => 'Ya existe un sitio con ese nombre.',
            'slug.required' => 'El slug público es obligatorio.',
            'slug.regex' => 'El slug solo admite minúsculas, números y guiones.',
            'slug.unique' => 'Ya existe un sitio con ese slug.',
            'imagen.image' => 'El archivo debe ser una imagen válida.',
            'imagen.max' => 'La imagen no debe superar los 2 MB.',
        ];
    }
}
