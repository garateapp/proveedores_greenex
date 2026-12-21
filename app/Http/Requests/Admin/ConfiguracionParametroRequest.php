<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ConfiguracionParametroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->puedeConfigurarParametros() ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['contratista_id', 'ubicacion_id', 'turno_tipo', 'vigente_desde', 'vigente_hasta'] as $field) {
            if ($this->input($field) === '' || $this->input($field) === null) {
                $this->merge([$field => null]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'clave' => ['required', 'string', 'max:100'],
            'valor' => ['required', 'numeric', 'min:0'],
            'descripcion' => ['required', 'string', 'max:255'],
            'contratista_id' => ['nullable', 'integer', 'exists:contratistas,id'],
            'ubicacion_id' => ['nullable', 'integer', 'exists:ubicaciones,id'],
            'turno_tipo' => ['nullable', 'string', 'in:diurno,nocturno'],
            'vigente_desde' => ['nullable', 'date'],
            'vigente_hasta' => ['nullable', 'date', 'after_or_equal:vigente_desde'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'clave.unique' => 'Ya existe un parámetro con esta clave.',
            'valor.min' => 'El valor no puede ser negativo.',
        ];
    }
}
