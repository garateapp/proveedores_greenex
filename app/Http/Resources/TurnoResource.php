<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TurnoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $personal = $this->personal_por_contratista ?? [];
        $dotacionTotal = array_sum(array_column($personal, 'cantidad'));

        $detalle = array_map(function (array $item): array {
            $contratista = app(\App\Models\Contratista::class)
                ->newQuery()
                ->where('id', $item['contratista_id'] ?? null)
                ->value('razon_social');

            return [
                'contratista_id' => $item['contratista_id'] ?? null,
                'contratista_nombre' => $contratista ?? 'Sin contratista',
                'cantidad' => (int) ($item['cantidad'] ?? 0),
            ];
        }, $personal);

        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'fecha' => $this->fecha?->toDateString(),
            'hora_inicio' => $this->hora_inicio?->format('H:i'),
            'hora_fin' => $this->hora_fin?->format('H:i'),
            'activo' => (bool) $this->activo,
            'dotacion_total' => (int) $dotacionTotal,
            'personal_por_contratista' => $detalle,
        ];
    }
}
