<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfiguracionParametroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->puedeConfigurarParametros() ?? false;
    }

    public function rules(): array
    {
        return [
            'clave' => ['required', 'string', 'max:100', Rule::unique('configuracion_parametros')->ignore($this->route('configuracionParametro'))],
            'valor' => ['required', 'numeric', 'min:0'],
            'descripcion' => ['required', 'string', 'max:255'],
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
