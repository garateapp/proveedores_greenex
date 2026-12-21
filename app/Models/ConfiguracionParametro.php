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
        'contratista_id',
        'ubicacion_id',
        'turno_tipo',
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

    public function contratista(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\Contratista::class);
    }

    public function ubicacion(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\Ubicacion::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeVigenteEn($query, string $fecha)
    {
        return $query->where(function ($q) use ($fecha): void {
            $q->whereNull('vigente_desde')
                ->orWhere('vigente_desde', '<=', $fecha);
        })->where(function ($q) use ($fecha): void {
            $q->whereNull('vigente_hasta')
                ->orWhere('vigente_hasta', '>=', $fecha);
        });
    }

    public function scopeParaContexto(
        $query,
        string $clave,
        ?int $contratistaId = null,
        ?int $ubicacionId = null,
        ?string $turnoTipo = null
    ) {
        return $query->where('clave', $clave)
            ->when($contratistaId, fn ($q) => $q->where('contratista_id', $contratistaId))
            ->when($ubicacionId, fn ($q) => $q->where('ubicacion_id', $ubicacionId))
            ->when($turnoTipo, fn ($q) => $q->where('turno_tipo', $turnoTipo));
    }

    /**
     * Get the active value for a given key and context on a specific date.
     *
     * Resolution priority: most specific context first (contratista + ubicacion + turno_tipo),
     * then falling back to less specific until a global value is found.
     */
    public static function valorEnFecha(
        string $clave,
        string $fecha,
        ?int $contratistaId = null,
        ?int $ubicacionId = null,
        ?string $turnoTipo = null
    ): float {
        $params = self::query()
            ->where('is_active', true)
            ->where('clave', $clave)
            ->vigenteEn($fecha)
            ->orderBy('vigente_desde', 'desc')
            ->get();

        if ($params->isEmpty()) {
            return 0.0;
        }

        $candidates = [];

        $add = function (callable $match, bool $applicable) use (&$candidates): void {
            if ($applicable) {
                $candidates[] = $match;
            }
        };

        // 1. contratista + ubicacion + turno_tipo
        $add(
            fn ($p) => $p->contratista_id === $contratistaId
                && $p->ubicacion_id === $ubicacionId
                && $p->turno_tipo === $turnoTipo,
            $contratistaId !== null && $ubicacionId !== null && $turnoTipo !== null
        );

        // 2. contratista + ubicacion (any shift)
        $add(
            fn ($p) => $p->contratista_id === $contratistaId
                && $p->ubicacion_id === $ubicacionId
                && $p->turno_tipo === null,
            $contratistaId !== null && $ubicacionId !== null
        );

        // 3. contratista + turno_tipo (no ubicacion)
        $add(
            fn ($p) => $p->contratista_id === $contratistaId
                && $p->ubicacion_id === null
                && $p->turno_tipo === $turnoTipo,
            $contratistaId !== null && $turnoTipo !== null
        );

        // 4. contratista only
        $add(
            fn ($p) => $p->contratista_id === $contratistaId
                && $p->ubicacion_id === null
                && $p->turno_tipo === null,
            $contratistaId !== null
        );

        // 5. ubicacion + turno_tipo (no contratista) - bonos por ubicación
        $add(
            fn ($p) => $p->contratista_id === null
                && $p->ubicacion_id === $ubicacionId
                && $p->turno_tipo === $turnoTipo,
            $ubicacionId !== null && $turnoTipo !== null
        );

        // 6. ubicacion only
        $add(
            fn ($p) => $p->contratista_id === null
                && $p->ubicacion_id === $ubicacionId
                && $p->turno_tipo === null,
            $ubicacionId !== null
        );

        // 7. global turno_tipo only
        $add(
            fn ($p) => $p->contratista_id === null
                && $p->ubicacion_id === null
                && $p->turno_tipo === $turnoTipo,
            $turnoTipo !== null
        );

        // 8. completely global
        $candidates[] = fn ($p) => $p->contratista_id === null
            && $p->ubicacion_id === null
            && $p->turno_tipo === null;

        foreach ($candidates as $candidate) {
            $match = $params->first($candidate);
            if ($match) {
                return (float) $match->valor;
            }
        }

        // Last resort: any active valid param with this clave
        return (float) ($params->first()?->valor ?? 0.0);
    }

    /** @deprecated Use valorEnFecha() instead. */
    public static function valor(string $clave): float
    {
        $param = self::query()
            ->active()
            ->where('clave', $clave)
            ->whereNull('contratista_id')
            ->whereNull('ubicacion_id')
            ->whereNull('turno_tipo')
            ->latest('vigente_desde')
            ->first();

        return $param?->valor ?? 0.0;
    }
}
