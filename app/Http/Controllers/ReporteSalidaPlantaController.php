<?php

namespace App\Http\Controllers;

use App\Models\ControlAccessLog;
use App\Models\SalidaPlanta;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReporteSalidaPlantaController extends Controller
{
    public function index(Request $request): Response
    {
        $timezone = config('app.timezone', 'America/Santiago');
        $dateFrom = $request->input('date_from', now($timezone)->toDateString());
        $dateTo = $request->input('date_to', $dateFrom);
        $umbralMinutos = max(0, (int) config('services.salida_planta.umbral_minutos', 15));

        $from = Carbon::parse($dateFrom, $timezone)->startOfDay();
        $to = Carbon::parse($dateTo, $timezone)->endOfDay();

        $salidas = SalidaPlanta::query()
            ->with(['tarjetaQr.asignacionActiva.trabajador.contratista'])
            ->whereBetween('marcado_en', [$from, $to])
            ->orderByDesc('marcado_en')
            ->get();

        $trabajadorIds = $salidas
            ->map(fn (SalidaPlanta $salida) => $salida->tarjetaQr?->asignacionActiva?->trabajador?->id)
            ->filter()
            ->unique()
            ->values();

        $ultimosLogs = ControlAccessLog::query()
            ->whereIn('personal_id', $trabajadorIds)
            ->whereNotNull('ultima_salida')
            ->orderByDesc('ultima_salida')
            ->get(['personal_id', 'departamento', 'ultima_salida'])
            ->unique('personal_id')
            ->keyBy('personal_id');

        $rows = $salidas->map(function (SalidaPlanta $salida) use ($ultimosLogs, $timezone, $umbralMinutos): array {
            $trabajador = $salida->tarjetaQr?->asignacionActiva?->trabajador;
            $personalId = $trabajador?->id;
            $log = $personalId ? $ultimosLogs->get($personalId) : null;

            $salidaAt = $salida->marcado_en?->copy()->setTimezone($timezone);
            $controlAt = $log?->ultima_salida?->copy()->setTimezone($timezone);

            $diferenciaMin = null;
            $estado = null;
            if ($salidaAt && $controlAt) {
                $diferenciaMin = (int) abs($salidaAt->diffInMinutes($controlAt));
                $estado = $diferenciaMin > $umbralMinutos ? 'sobre_umbral' : 'dentro_umbral';
            }

            $nombre = $trabajador ? trim(($trabajador->nombre ?? '').' '.($trabajador->apellido ?? '')) : null;

            return [
                'id' => $salida->id,
                'nombre' => $nombre !== '' && $nombre !== null ? $nombre : '-',
                'departamento' => $log?->departamento ?: '-',
                'tarjeta_qr' => $salida->codigo_qr,
                'hora_salida_planta' => $salidaAt?->format('Y-m-d H:i:s'),
                'hora_salida_control_acceso' => $controlAt?->format('Y-m-d H:i:s'),
                'diferencia_minutos' => $diferenciaMin,
                'estado' => $estado,
            ];
        })->values();

        return Inertia::render('herramientas/reporte-salida-planta', [
            'rows' => $rows,
            'filters' => [
                'date_from' => $from->toDateString(),
                'date_to' => $to->toDateString(),
            ],
            'umbral_minutos' => $umbralMinutos,
        ]);
    }
}
