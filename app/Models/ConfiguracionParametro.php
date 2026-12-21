<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfiguracionParametro extends Model
{
    /** @use HasFactory<\Database\Factories\ConfiguracionParametroFactory> */
    use HasFactory;

    protected $fillable = [
        'clave',
        'valor',
        'descripcion',
        'vigente_desde',
        'vigente_hasta',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'vigente_desde' => 'date',
            'vigente_hasta' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('vigente_hasta')
                    ->orWhere('vigente_hasta', '>=', now()->toDateString());
            });
    }

    /**
     * Get the active value for a given key.
     */
    public static function valor(string $clave): float
    {
        $param = self::query()
            ->active()
            ->where('clave', $clave)
            ->latest('vigente_desde')
            ->first();

        return $param?->valor ?? 0.0;
    }
}
