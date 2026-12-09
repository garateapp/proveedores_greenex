<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FiltroGarateReporteController extends Controller
{
    public function index(Request $request): Response
    {
        $timezone = config('app.timezone', 'America/Santiago');
        $dateFrom = $request->input('date_from', now($timezone)->toDateString());
        $dateTo = $request->input('date_to', $dateFrom);

        $from = Carbon::parse($dateFrom, $timezone)->startOfDay();
        $to = Carbon::parse($dateTo, $timezone)->endOfDay();

        $salidas = Scan::query()
            ->where('direction', 'salida')
            ->whereBetween('scanned_at', [$from, $to])
            ->orderByDesc('scanned_at')
            ->get();

        $qrCodes = $salidas->pluck('qr_data')->unique()->values();

        $tarjetas = \App\Models\TarjetaQr::query()
            ->whereIn('codigo_qr', $qrCodes)
            ->with(['asignacionActiva.trabajador.contratista'])
            ->get()
            ->keyBy('codigo_qr');

        // Entradas posteriores por QR (para emparejar salida -> siguiente entrada)
        $entradas = Scan::query()
            ->where('direction', 'entrada')
            ->whereIn('qr_data', $qrCodes)
            ->where('scanned_at', '>=', $from)
            ->orderBy('scanned_at')
            ->get(['qr_data', 'scanned_at'])
            ->groupBy('qr_data');

        $rows = $salidas->map(function (Scan $salida) use ($tarjetas, $entradas, $timezone): array {
            $tarjeta = $tarjetas->get($salida->qr_data);
            $asignacion = $tarjeta?->asignacionActiva;
            $trabajador = $asignacion?->trabajador;

            $entrada = isset($entradas[$salida->qr_data])
                ? $entradas[$salida->qr_data]->first(fn ($e) => $e->scanned_at > $salida->scanned_at)
                : null;

            $salidaAt = $salida->scanned_at?->copy()->setTimezone($timezone);
            $entradaAt = $entrada?->scanned_at?->copy()->setTimezone($timezone);
            $diferenciaMin = ($salidaAt && $entradaAt) ? (int) $salidaAt->diffInMinutes($entradaAt) : null;

            $nombre = $trabajador ? trim(($trabajador->nombre ?? '').' '.($trabajador->apellido ?? '')) : null;
            $contratista = $trabajador?->contratista?->razon_social
                ?? $trabajador?->contratista?->nombre_fantasia
                ?? null;

            return [
                'id' => $salida->id,
                'tarjeta_qr' => $salida->qr_data,
                'nombre' => $nombre ?: '-',
                'hora_salida' => $salidaAt?->format('Y-m-d H:i:s'),
                'hora_entrada' => $entradaAt?->format('Y-m-d H:i:s'),
                'diferencia_minutos' => $diferenciaMin,
                'contratista' => $contratista ?: '-',
                'filtro' => $salida->filter_name,
            ];
        })->values();

        return Inertia::render('herramientas/reporte-filtro-garate', [
            'rows' => $rows,
            'filters' => [
                'date_from' => $from->toDateString(),
                'date_to' => $to->toDateString(),
            ],
        ]);
    }
}
