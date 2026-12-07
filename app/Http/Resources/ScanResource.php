<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'qr' => $this->qr_data,
            'tipo' => $this->direction,
            'filtro' => $this->filter_id,
            'filtroNombre' => $this->filter_name,
            'fecha' => $this->scanned_at?->setTimezone(config('app.timezone', 'America/Santiago'))->format('Y-m-d\TH:i:sP'),
        ];
    }
}
