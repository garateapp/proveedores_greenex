<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MatrizDocumentacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'estado' => ['nullable', 'in:activo,inactivo'],
            'contratista_id' => ['nullable', 'integer', 'exists:contratistas,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'search.string' => 'La búsqueda debe ser un texto válido.',
            'search.max' => 'La búsqueda no puede superar los 120 caracteres.',
            'estado.in' => 'El estado seleccionado no es válido.',
            'contratista_id.integer' => 'El contratista seleccionado no es válido.',
            'contratista_id.exists' => 'El contratista seleccionado no existe.',
        ];
    }
}
