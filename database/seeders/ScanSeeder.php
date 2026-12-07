<?php

namespace Database\Seeders;

use App\Models\Filter;
use App\Models\Scan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ScanSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $filters = Filter::active()->pluck('id')->toArray();

        if ($filters === []) {
            return;
        }

        $scans = [];
        $now = now();

        for ($i = 0; $i < 200; $i++) {
            $daysAgo = rand(0, 6);
            $hours = rand(6, 18);
            $minutes = rand(0, 59);
            $seconds = rand(0, 59);

            $scannedAt = $now->copy()->subDays($daysAgo)->setTime($hours, $minutes, $seconds);

            $direction = rand(0, 1) ? 'entrada' : 'salida';

            $scans[] = [
                'qr_data' => 'QR'.str_pad(rand(1, 50), 4, '0', STR_PAD_LEFT),
                'direction' => $direction,
                'filter_id' => $filters[array_rand($filters)],
                'filter_name' => 'Filtro '.rand(1, 3),
                'scanned_at' => $scannedAt,
                'source_ip' => '192.168.1.'.rand(1, 255),
                'device_id' => 'device-'.rand(1, 10),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        Scan::insert($scans);
    }
}
