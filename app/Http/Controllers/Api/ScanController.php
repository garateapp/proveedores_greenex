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

        // Si el string ISO viene con 'Z' u offset, Carbon detecta su zona automáticamente.
        // Si viene sin zona horaria, asumimos 'UTC' y luego convertimos a America/Santiago.
        $fechaScan = Carbon::parse($data['fecha'], 'UTC')->setTimezone($timezone);

        // Formateamos a 'Y-m-d H:i:s' para evitar que MySQL/Eloquent la reconvierta
        $fechaFormateada = $fechaScan->format('Y-m-d H:i:s');

        $existing = Scan::where('qr_data', $data['qr'])
            ->where('filter_id', $data['filtro'])
            ->whereBetween('scanned_at', [
                $fechaScan->copy()->subSeconds(2)->format('Y-m-d H:i:s'),
                $fechaScan->copy()->addSeconds(2)->format('Y-m-d H:i:s'),
            ])
            ->first();

        if ($existing) {
            return response()->json([
                'ok' => true,
                'scan' => new ScanResource($existing),
                'received_at' => now($timezone)->toISOString(),
            ], 200);
        }

        $scan = Scan::create([
            'qr_data' => $data['qr'],
            'direction' => $data['tipo'],
            'filter_id' => $data['filtro'],
            'filter_name' => $data['filtroNombre'],
            'scanned_at' => $fechaFormateada,
            'source_ip' => $request->ip(),
            'device_id' => $request->header('X-Device-Id'),
        ]);

        return response()->json([
            'ok' => true,
            'scan' => new ScanResource($scan),
            'received_at' => now($timezone)->toISOString(),
        ], 201);
    }

    public function index(Request $request)
    {
        $timezone = config('app.timezone', 'America/Santiago');
        $query = Scan::query()->with('filter')
            ->when($request->desde, fn ($q) => $q->where('scanned_at', '>=', Carbon::parse($request->desde, $timezone)->format('Y-m-d H:i:s')))
            ->when($request->hasta, fn ($q) => $q->where('scanned_at', '<=', Carbon::parse($request->hasta, $timezone)->format('Y-m-d H:i:s')))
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
            'fecha' => $scan->scanned_at
                ? Carbon::parse($scan->getRawOriginal('scanned_at'), $timezone)->format('Y-m-d\TH:i:sP')
                : null,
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
                $dia->format('Y-m-d H:i:s'),
                $dia->copy()->endOfDay()->format('Y-m-d H:i:s'),
            ]);
        }

        // Usamos clone para no mutar el $query base entre entrada y salida
        $entradas = (clone $query)->where('direction', 'entrada')->count();
        $salidas = (clone $query)->where('direction', 'salida')->count();

        return response()->json([
            'entradas' => $entradas,
            'salidas' => $salidas,
            'pendientes_conteo_no_aplica' => 0,
        ]);
    }
}
