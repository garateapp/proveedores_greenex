<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreSalidaPlantaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'codigo_qr' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo_qr.required' => 'Debes enviar el código QR de la tarjeta para registrar la salida de planta.',
            'codigo_qr.string' => 'El código QR debe ser un texto válido.',
            'codigo_qr.max' => 'El código QR es demasiado largo (máximo 255 caracteres).',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'ok' => false,
            'message' => 'Los datos enviados no son válidos. Revisa la información e inténtalo nuevamente.',
            'error_code' => 'DATOS_INVALIDOS',
            'errors' => $validator->errors(),
        ], 422));
    }
}
