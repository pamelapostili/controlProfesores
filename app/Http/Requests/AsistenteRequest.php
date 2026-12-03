<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AsistenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mensaje' => ['required', 'string', 'min:1', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'mensaje.required' => 'Escribe una pregunta para el asistente.',
            'mensaje.string' => 'El mensaje debe ser un texto válido.',
            'mensaje.max' => 'El mensaje no puede superar los 500 caracteres.',
        ];
    }
}