<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Scan extends Model
{
    use HasFactory;

    protected $fillable = [
        'qr_data',
        'direction',
        'filter_id',
        'filter_name',
        'scanned_at',
        'source_ip',
        'device_id',
    ];

    protected function casts(): array
    {
        return [
            'scanned_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function filter(): BelongsTo
    {
        return $this->belongsTo(Filter::class, 'filter_id');
    }

    public function scopeLatestPerQr($query)
    {
        return $query->selectRaw('*, MAX(scanned_at) as latest_scanned_at')
            ->groupBy('qr_data');
    }
}
