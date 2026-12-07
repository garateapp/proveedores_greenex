<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ValidarDotacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'turno_id' => ['required', 'integer'],
            'fecha' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'turno_id.required' => 'El identificador del turno es obligatorio.',
            'turno_id.integer' => 'El identificador del turno debe ser un número entero.',
            'turno_id.exists' => 'No existe un turno con el identificador proporcionado.',
            'fecha.required' => 'La fecha es obligatoria.',
            'fecha.date_format' => 'La fecha debe tener el formato YYYY-MM-DD (ej. 2026-12-07).',
        ];
    }
}
