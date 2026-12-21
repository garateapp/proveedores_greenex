<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class CostoManoObraReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->puedeConfigurarParametros() ?? false;
    }

    public function prepareForValidation(): void
    {
        $contratistaIds = $this->input('contratista_ids');

        if (is_string($contratistaIds) && $contratistaIds !== '') {
            $this->merge([
                'contratista_ids' => explode(',', $contratistaIds),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'contratista_ids' => ['nullable', 'array'],
            'contratista_ids.*' => ['integer', 'exists:contratistas,id'],
            'periodo' => ['nullable', 'string', 'in:diario,semanal,mensual'],
        ];
    }

    public function dateFrom(): Carbon
    {
        $dateFrom = $this->validated('date_from');

        if (! $dateFrom) {
            return now(config('app.timezone', 'America/Santiago'))->startOfMonth();
        }

        return Carbon::parse($dateFrom, config('app.timezone', 'America/Santiago'))->startOfDay();
    }

    public function dateTo(): Carbon
    {
        $dateTo = $this->validated('date_to');

        if (! $dateTo) {
            return now(config('app.timezone', 'America/Santiago'))->endOfMonth();
        }

        return Carbon::parse($dateTo, config('app.timezone', 'America/Santiago'))->endOfDay();
    }

    public function contratistaIds(): array
    {
        return (array) $this->validated('contratista_ids');
    }
}
