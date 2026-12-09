<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalidaPlanta extends Model
{
    use HasFactory;

    protected $fillable = [
        'tarjeta_qr_id',
        'codigo_qr',
        'marcado_en',
    ];

    protected function casts(): array
    {
        return [
            'marcado_en' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function tarjetaQr(): BelongsTo
    {
        return $this->belongsTo(TarjetaQr::class);
    }
}
