<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'max:255'],
            'tipo' => ['nullable', 'string', 'in:estudiante,egresado,empresa,admin'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Por favor completa todos los campos.',
            'password.required' => 'Por favor completa todos los campos.',
            'tipo.in' => 'El tipo de usuario seleccionado no es válido.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'ok' => false,
                'msg' => $validator->errors()->first() ?: 'Datos inválidos.',
            ], 422)
        );
    }
}
