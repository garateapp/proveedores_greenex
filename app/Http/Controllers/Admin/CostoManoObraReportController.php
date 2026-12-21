<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CostoManoObraReportRequest;
use App\Models\ConfiguracionParametro;
use App\Models\Contratista;
use App\Models\MarcacionPacking;
use App\Models\Turno;
use App\Models\ValeAlmuerzo;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Response as FacadeResponse;
use Inertia\Inertia;
use Inertia\Response;

class CostoManoObraReportController extends Controller
{
    public function index(CostoManoObraReportRequest $request): Response
    {
        $dateFrom = $request->dateFrom();
        $dateTo = $request->dateTo();
        $contratistaIds = $request->contratistaIds();
        $periodo = $request->input('periodo', 'diario');

        $query = MarcacionPacking::query()
            ->with(['trabajador.contratista'])
            ->whereDate('marcado_en', '>=', $dateFrom->toDateString())
            ->whereDate('marcado_en', '<=', $dateTo->toDateString());

        if (! empty($contratistaIds)) {
            $query->whereHas('trabajador', function ($q) use ($contratistaIds): void {
                $q->whereIn('contratista_id', $contratistaIds);
            });
        }

        $marcaciones = $query->orderBy('trabajador_id', 'asc')
            ->orderBy('marcado_en', 'asc')
            ->get();

        $period = CarbonPeriod::create($dateFrom, $dateTo);
        $turnosByDate = [];
        $valesByDate = [];
        foreach ($period as $date) {
            $fechaStr = $date->toDateString();
            $turnosByDate[$fechaStr] = Turno::query()
                ->where('fecha', $fechaStr)
                ->orderBy('hora_inicio')
                ->get();

            $valesByDate[$fechaStr] = ValeAlmuerzo::query()
                ->whereDate('emitido_en', '>=', $fechaStr.' 00:00:00')
                ->whereDate('emitido_en', '<=', $fechaStr.' 23:59:59')
                ->pluck('trabajador_id')
                ->toArray();
        }

        $agrupadas = $marcaciones->groupBy(fn ($m) => $m->trabajador_id.'|'.$m->marcado_en->toDateString());

        $detalle = [];
        $totales = [
            'horas' => 0.0,
            'costo_hora' => 0.0,
            'costo_almuerzo' => 0.0,
            'total' => 0.0,
            'trabajadores' => 0,
            'dias' => 0,
        ];

        $trabajadoresVistos = [];

        foreach ($agrupadas as $key => $marcacionesDelDia) {
            /** @var \App\Models\MarcacionPacking $primera */
            $primera = $marcacionesDelDia->first();
            $trabajador = $primera->trabajador;

            if (! $trabajador) {
                continue;
            }

            $contratista = $trabajador->contratista;
            $fecha = $primera->marcado_en->toDateString();
            $ubicacionId = $primera->ubicacion_id;
            $contratistaId = $contratista?->id;

            if (! isset($trabajadoresVistos[$trabajador->id])) {
                $trabajadoresVistos[$trabajador->id] = true;
                $totales['trabajadores']++;
            }

            $turnosDelDia = $turnosByDate[$fecha] ?? collect();
            $horasTurno = 0.0;
            $turnoNombre = null;
            $turnoTipo = null;

            if ($turnosDelDia->isNotEmpty()) {
                $turno = $turnosDelDia->first();
                $turnoNombre = $turno->nombre;
                $turnoTipo = $turno->tipo_turno;
                $inicio = $turno->hora_inicio;
                $fin = $turno->hora_fin;
                $horasTurno = $inicio->diffInMinutes($fin) / 60;
            } else {
                $primeraHora = $marcacionesDelDia->min('marcado_en');
                $ultimaHora = $marcacionesDelDia->max('marcado_en');
                $horasTurno = $primeraHora->diffInMinutes($ultimaHora) / 60;
            }

            $valorHora = ConfiguracionParametro::valorEnFecha(
                'valor_hora_contratista',
                $fecha,
                $contratistaId,
                $ubicacionId,
                $turnoTipo
            );
            $valorTicketAlmuerzo = ConfiguracionParametro::valorEnFecha(
                'valor_ticket_almuerzo',
                $fecha,
                $contratistaId,
                $ubicacionId,
                $turnoTipo
            );

            $tieneAlmuerzo = in_array($trabajador->id, $valesByDate[$fecha] ?? []);
            $costoAlmuerzo = $tieneAlmuerzo ? $valorTicketAlmuerzo : 0.0;

            $costoHora = $horasTurno * $valorHora;
            $costoDia = $costoHora + $costoAlmuerzo;

            $detalle[] = [
                'fecha' => $fecha,
                'trabajador' => $trabajador->nombre_completo,
                'documento' => $trabajador->documento,
                'contratista' => $contratista?->razon_social ?? '-',
                'contratista_id' => $contratista?->id,
                'ubicacion_id' => $ubicacionId,
                'turno' => $turnoNombre,
                'tipo_turno' => $turnoTipo,
                'horas' => round($horasTurno, 2),
                'valor_hora' => round($valorHora, 2),
                'costo_hora' => round($costoHora, 2),
                'tiene_almuerzo' => $tieneAlmuerzo,
                'valor_almuerzo' => round($valorTicketAlmuerzo, 2),
                'costo_almuerzo' => round($costoAlmuerzo, 2),
                'total_dia' => round($costoDia, 2),
                'marcaciones' => $marcacionesDelDia->count(),
            ];

            $totales['horas'] += $horasTurno;
            $totales['costo_hora'] += $costoHora;
            $totales['costo_almuerzo'] += $costoAlmuerzo;
            $totales['total'] += $costoDia;
            $totales['dias']++;
        }

        $resumenContratistas = collect($detalle)->groupBy('contratista')->map(function ($items, $contratista) {
            return [
                'contratista' => $contratista,
                'trabajadores' => $items->pluck('documento')->unique()->count(),
                'dias' => $items->count(),
                'horas' => round($items->sum('horas'), 2),
                'costo_total' => round($items->sum('total_dia'), 2),
            ];
        })->values()->all();

        $contratistas = Contratista::query()
            ->select(['id', 'razon_social'])
            ->orderBy('razon_social')
            ->get()
            ->map(fn (Contratista $c) => [
                'id' => $c->id,
                'nombre' => $c->razon_social,
            ])
            ->values();

        return Inertia::render('admin/reportes/costo-mano-obra', [
            'detalle' => $detalle,
            'resumen_contratistas' => $resumenContratistas,
            'totales' => [
                'horas' => round($totales['horas'], 2),
                'costo_hora' => round($totales['costo_hora'], 2),
                'costo_almuerzo' => round($totales['costo_almuerzo'], 2),
                'total' => round($totales['total'], 2),
                'trabajadores' => $totales['trabajadores'],
                'dias' => $totales['dias'],
            ],
            'contratistas' => $contratistas,
            'parametros' => [
                'valor_hora_contratista' => ConfiguracionParametro::valorEnFecha(
                    'valor_hora_contratista',
                    $dateFrom->toDateString()
                ),
                'valor_ticket_almuerzo' => ConfiguracionParametro::valorEnFecha(
                    'valor_ticket_almuerzo',
                    $dateFrom->toDateString()
                ),
            ],
            'filters' => [
                'date_from' => $dateFrom->toDateString(),
                'date_to' => $dateTo->toDateString(),
                'contratista_ids' => $contratistaIds,
                'periodo' => $periodo,
            ],
        ]);
    }

    public function export(CostoManoObraReportRequest $request)
    {
        $dateFrom = $request->dateFrom();
        $dateTo = $request->dateTo();
        $contratistaIds = $request->contratistaIds();

        $query = MarcacionPacking::query()
            ->with(['trabajador.contratista'])
            ->whereDate('marcado_en', '>=', $dateFrom->toDateString())
            ->whereDate('marcado_en', '<=', $dateTo->toDateString());

        if (! empty($contratistaIds)) {
            $query->whereHas('trabajador', function ($q) use ($contratistaIds): void {
                $q->whereIn('contratista_id', $contratistaIds);
            });
        }

        $marcaciones = $query->orderBy('trabajador_id', 'asc')
            ->orderBy('marcado_en', 'asc')
            ->get();

        $period = CarbonPeriod::create($dateFrom, $dateTo);
        $turnosByDate = [];
        $valesByDate = [];
        foreach ($period as $date) {
            $fechaStr = $date->toDateString();
            $turnosByDate[$fechaStr] = Turno::query()
                ->where('fecha', $fechaStr)
                ->orderBy('hora_inicio')
                ->get();

            $valesByDate[$fechaStr] = ValeAlmuerzo::query()
                ->whereDate('emitido_en', '>=', $fechaStr.' 00:00:00')
                ->whereDate('emitido_en', '<=', $fechaStr.' 23:59:59')
                ->pluck('trabajador_id')
                ->toArray();
        }

        $agrupadas = $marcaciones->groupBy(fn ($m) => $m->trabajador_id.'|'.$m->marcado_en->toDateString());

        $rows = [];
        $rows[] = [
            'Fecha',
            'Trabajador',
            'Documento',
            'Contratista',
            'Turno',
            'Horas',
            'Valor Hora',
            'Costo Hora',
            'Tiene Almuerzo',
            'Costo Almuerzo',
            'Total Día',
        ];

        $totalHoras = 0.0;
        $totalCostoHora = 0.0;
        $totalAlmuerzo = 0.0;
        $totalGeneral = 0.0;

        foreach ($agrupadas as $key => $marcacionesDelDia) {
            /** @var \App\Models\MarcacionPacking $primera */
            $primera = $marcacionesDelDia->first();
            $trabajador = $primera->trabajador;

            if (! $trabajador) {
                continue;
            }

            $contratista = $trabajador->contratista;
            $fecha = $primera->marcado_en->toDateString();
            $ubicacionId = $primera->ubicacion_id;
            $contratistaId = $contratista?->id;

            $turnosDelDia = $turnosByDate[$fecha] ?? collect();
            $horasTurno = 0.0;
            $turnoNombre = null;
            $turnoTipo = null;

            if ($turnosDelDia->isNotEmpty()) {
                $turno = $turnosDelDia->first();
                $turnoNombre = $turno->nombre;
                $turnoTipo = $turno->tipo_turno;
                $inicio = $turno->hora_inicio;
                $fin = $turno->hora_fin;
                $horasTurno = $inicio->diffInMinutes($fin) / 60;
            } else {
                $primeraHora = $marcacionesDelDia->min('marcado_en');
                $ultimaHora = $marcacionesDelDia->max('marcado_en');
                $horasTurno = $primeraHora->diffInMinutes($ultimaHora) / 60;
            }

            $valorHora = ConfiguracionParametro::valorEnFecha(
                'valor_hora_contratista',
                $fecha,
                $contratistaId,
                $ubicacionId,
                $turnoTipo
            );
            $valorTicketAlmuerzo = ConfiguracionParametro::valorEnFecha(
                'valor_ticket_almuerzo',
                $fecha,
                $contratistaId,
                $ubicacionId,
                $turnoTipo
            );

            $tieneAlmuerzo = in_array($trabajador->id, $valesByDate[$fecha] ?? []);
            $costoAlmuerzo = $tieneAlmuerzo ? $valorTicketAlmuerzo : 0.0;

            $costoHora = $horasTurno * $valorHora;
            $costoDia = $costoHora + $costoAlmuerzo;

            $rows[] = [
                $fecha,
                $trabajador->nombre_completo,
                $trabajador->documento,
                $contratista?->razon_social ?? '-',
                $turnoNombre ?? '-',
                round($horasTurno, 2),
                round($valorHora, 2),
                round($costoHora, 2),
                $tieneAlmuerzo ? 'Sí' : 'No',
                round($costoAlmuerzo, 2),
                round($costoDia, 2),
            ];

            $totalHoras += $horasTurno;
            $totalCostoHora += $costoHora;
            $totalAlmuerzo += $costoAlmuerzo;
            $totalGeneral += $costoDia;
        }

        $rows[] = ['', '', '', '', '', round($totalHoras, 2), '', round($totalCostoHora, 2), '', $totalAlmuerzo, round($totalGeneral, 2)];

        $csv = array_map(function ($row) {
            return implode("\t", array_map(fn ($cell) => '"'.str_replace('"', '""', (string) $cell).'"', $row));
        }, $rows);

        $content = implode("\n", $csv);

        $from = $dateFrom->toDateString();
        $to = $dateTo->toDateString();

        return FacadeResponse::make($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"costo-mano-obra-{$from}_a_{$to}.csv\"",
        ]);
    }
}
