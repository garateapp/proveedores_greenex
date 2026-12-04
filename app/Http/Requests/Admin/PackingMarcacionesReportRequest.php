<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class PackingMarcacionesReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function prepareForValidation(): void
    {
        $contratistaIds = $this->input('contratista_ids');

        if (is_string($contratistaIds) && $contratistaIds !== '') {
            $this->merge([
                'contratista_ids' => explode(',', $contratistaIds),
            ]);
        }

        $turnoId = $this->input('turno_id');

        if ($turnoId === 'all' || $turnoId === '') {
            $this->merge(['turno_id' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'contratista_ids' => ['nullable', 'array'],
            'contratista_ids.*' => ['integer', 'exists:contratistas,id'],
            'turno_id' => ['nullable', 'integer', 'exists:turnos,id'],
        ];
    }

    public function dateFrom(): ?Carbon
    {
        $date = $this->validated('date_from');

        return $date ? Carbon::parse($date, config('app.timezone', 'America/Santiago'))->startOfDay() : null;
    }

    public function dateTo(): ?Carbon
    {
        $date = $this->validated('date_to');

        return $date ? Carbon::parse($date, config('app.timezone', 'America/Santiago'))->endOfDay() : null;
    }

    public function contratistaIds(): array
    {
        return (array) $this->validated('contratista_ids');
    }

    public function turnoId(): ?int
    {
        return $this->validated('turno_id') ? (int) $this->validated('turno_id') : null;
    }

    public function isSingleDay(): bool
    {
        $from = $this->dateFrom();
        $to = $this->dateTo();

        return $from !== null && $to !== null && $from->isSameDay($to);
    }
}
