<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Concerns\RespuestasApi;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class LoginRequest extends FormRequest
{
    use RespuestasApi;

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
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico debe tener un formato válido.',
            'email.max' => 'El correo electrónico no puede superar los 255 caracteres.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.string' => 'La contraseña debe ser un texto válido.',
            'password.max' => 'La contraseña no puede superar los 255 caracteres.',
            'remember.boolean' => 'La opción "recordarme" debe ser verdadera o falsa.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'email' => 'correo electrónico',
            'password' => 'contraseña',
            'remember' => 'recordar sesión',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || $this->is('api/*')) {
            $errores = $validator->errors()->toArray();

            throw new HttpResponseException(
                $this->respuestaFallida(
                    'Los datos de acceso no son válidos.',
                    $errores,
                    422,
                    ['message' => 'Los datos de acceso no son válidos.', 'errors' => $errores],
                ),
            );
        }

        parent::failedValidation($validator);
    }
}
