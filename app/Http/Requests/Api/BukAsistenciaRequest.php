<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class BukAsistenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha_from' => 'nullable|date',
            'fecha_to' => 'nullable|date|after_or_equal:fecha_from',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:1000',
            'rut' => 'nullable|string|max:20',
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_to.after_or_equal' => 'La fecha hasta debe ser mayor o igual a la fecha desde.',
            'per_page.max' => 'El máximo de resultados por página es 1000.',
        ];
    }
}
