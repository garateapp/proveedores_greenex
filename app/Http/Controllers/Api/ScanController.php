<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreScanRequest;
use App\Http\Resources\ScanResource;
use App\Models\Scan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ScanController extends Controller
{
    public function store(StoreScanRequest $request)
    {
        $data = $request->validated();
        $timezone = config('app.timezone', 'America/Santiago');

        $fechaScan = Carbon::parse($data['fecha'], $timezone);

        $existing = Scan::where('qr_data', $data['qr'])
            ->where('filter_id', $data['filtro'])
            ->whereBetween('scanned_at', [
                $fechaScan->copy()->subSeconds(2),
                $fechaScan->copy()->addSeconds(2),
            ])
            ->first();

        if ($existing) {
            return response()->json([
                'ok' => true,
                'scan' => new ScanResource($existing),
                'received_at' => now()->toISOString(),
            ], 200);
        }

        $scan = Scan::create([
            'qr_data' => $data['qr'],
            'direction' => $data['tipo'],
            'filter_id' => $data['filtro'],
            'filter_name' => $data['filtroNombre'],
            'scanned_at' => $fechaScan,
            'source_ip' => $request->ip(),
            'device_id' => $request->header('X-Device-Id'),
        ]);

        return response()->json([
            'ok' => true,
            'scan' => new ScanResource($scan),
            'received_at' => now()->toISOString(),
        ], 201);
    }

    public function index(Request $request)
    {
        $timezone = config('app.timezone', 'America/Santiago');
        $query = Scan::query()->with('filter')
            ->when($request->desde, fn ($q) => $q->where('scanned_at', '>=', Carbon::parse($request->desde, $timezone)))
            ->when($request->hasta, fn ($q) => $q->where('scanned_at', '<=', Carbon::parse($request->hasta, $timezone)))
            ->when($request->filtro, fn ($q) => $q->where('filter_id', $request->filtro))
            ->when($request->tipo, fn ($q) => $q->where('direction', $request->tipo))
            ->when($request->search, fn ($q) => $q->where('qr_data', 'like', "%{$request->search}%"))
            ->latest('scanned_at');

        $scans = $query->paginate(50)->through(fn ($scan) => [
            'id' => $scan->id,
            'qr' => $scan->qr_data,
            'tipo' => $scan->direction,
            'filtro' => $scan->filter_id,
            'filtroNombre' => $scan->filter_name,
            'fecha' => $scan->scanned_at?->setTimezone($timezone)->format('Y-m-d\TH:i:sP'),
        ]);

        return response()->json($scans);
    }

    public function resumen(Request $request)
    {
        $timezone = config('app.timezone', 'America/Santiago');
        $query = Scan::query();

        if ($request->filtro) {
            $query->where('filter_id', $request->filtro);
        }

        if ($request->dia) {
            $dia = Carbon::parse($request->dia, $timezone)->startOfDay();
            $query->whereBetween('scanned_at', [
                $dia,
                $dia->copy()->endOfDay(),
            ]);
        }

        $entradas = $query->where('direction', 'entrada')->count();
        $salidas = $query->where('direction', 'salida')->count();

        return response()->json([
            'entradas' => $entradas,
            'salidas' => $salidas,
            'pendientes_conteo_no_aplica' => 0,
        ]);
    }

    public function estado(Request $request)
    {
        $timezone = config('app.timezone', 'America/Santiago');
        $latestScans = Scan::select('qr_data', 'direction', 'scanned_at')
            ->selectRaw('MAX(scanned_at) as latest_scanned_at, COUNT(*) as total_escaneos')
            ->groupBy('qr_data', 'direction', 'scanned_at')
            ->latest('scanned_at')
            ->get();

        $porQr = [];

        foreach ($latestScans as $scan) {
            if (! isset($porQr[$scan->qr_data]) || $scan->scanned_at > $porQr[$scan->qr_data]['ultimo_en']) {
                $porQr[$scan->qr_data] = [
                    'qr' => $scan->qr_data,
                    'dentro' => $scan->direction === 'entrada',
                    'ultimo_movimiento' => $scan->direction,
                    'ultimo_en' => $scan->scanned_at?->setTimezone($timezone)->format('Y-m-d\TH:i:sP'),
                    'total_escaneos' => $scan->total_escaneos,
                ];
            }
        }

        return response()->json(array_values($porQr));
    }
}
