<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'qr' => ['required', 'string', 'max:500'],
            'tipo' => ['required', Rule::in(['entrada', 'salida'])],
            'filtro' => ['required', 'integer', 'exists:filters,id'],
            'filtroNombre' => ['required', 'string', 'max:100'],
            'fecha' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'qr.required' => 'El QR es requerido.',
            'tipo.required' => 'El tipo es requerido.',
            'tipo.in' => 'El tipo debe ser entrada o salida.',
            'filtro.required' => 'El filtro es requerido.',
            'filtro.exists' => 'El filtro seleccionado no existe.',
            'filtroNombre.required' => 'El nombre del filtro es requerido.',
            'fecha.required' => 'La fecha es requerida.',
            'fecha.date_format' => 'La fecha debe ser ISO 8601 válida.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'qr' => trim((string) $this->input('qr')),
        ]);
    }
}
