<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class AsistenciaSinMarcaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'turno_id' => ['nullable', 'integer', 'exists:turnos,id'],
        ];
    }

    public function reportDate(): Carbon
    {
        $timezone = config('app.timezone', 'America/Santiago');
        $date = $this->validated('date') ?? now($timezone)->toDateString();

        return Carbon::parse($date, $timezone)->startOfDay();
    }
}
