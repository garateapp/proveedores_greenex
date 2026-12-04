<?php

namespace App\Http\Controllers\Admin;

use App\Exports\PackingMarcacionesReportExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PackingMarcacionesReportRequest;
use App\Models\Contratista;
use App\Models\MarcacionPacking;
use App\Models\Turno;
use App\Models\Ubicacion;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PackingMarcacionesReportController extends Controller
{
    public function index(PackingMarcacionesReportRequest $request): Response
    {
        $validated = $request->validated();
        $dateFrom = $request->dateFrom();
        $dateTo = $request->dateTo();
        $contratistaIds = $request->contratistaIds();
        $turnoId = $request->turnoId();
        $isSingleDay = $request->isSingleDay();

        $query = MarcacionPacking::query()
            ->with(['trabajador.contratista', 'ubicacion']);

        if ($dateFrom) {
            $query->whereDate('marcado_en', '>=', $dateFrom->toDateString());
        }

        if ($dateTo) {
            $query->whereDate('marcado_en', '<=', $dateTo->toDateString());
        }

        if (! empty($contratistaIds)) {
            $query->whereHas('trabajador', function ($q) use ($contratistaIds): void {
                $q->whereIn('contratista_id', $contratistaIds);
            });
        }

        $turnos = collect();
        if ($isSingleDay && $dateFrom) {
            $turnos = Turno::query()
                ->where('fecha', $dateFrom->toDateString())
                ->orderBy('hora_inicio')
                ->get();

            if ($turnoId) {
                $turno = $turnos->firstWhere('id', $turnoId);
                if ($turno) {
                    $query->whereTime('marcado_en', '>=', $turno->hora_inicio->format('H:i:s'))
                        ->whereTime('marcado_en', '<=', $turno->hora_fin->format('H:i:s'));
                }
            }
        }

        $marcaciones = $query
            ->orderByDesc('marcado_en')
            ->get()
            ->map(fn (MarcacionPacking $m): array => [
                'id' => $m->id,
                'marcado_en' => $m->marcado_en?->format('Y-m-d H:i:s'),
                'trabajador' => $m->trabajador?->nombre_completo,
                'documento' => $m->trabajador?->documento,
                'contratista' => $m->trabajador?->contratista?->razon_social,
                'contratista_id' => $m->trabajador?->contratista_id,
                'numero_serie' => $m->numero_serie_snapshot,
                'codigo_qr' => $m->codigo_qr_snapshot,
                'ubicacion' => $m->ubicacion?->nombre ?? $m->ubicacion_texto,
                'device_id' => $m->device_id,
                'sync_batch_id' => $m->sync_batch_id,
            ])
            ->values();

        $total = $marcaciones->count();
        $trabajadoresUnicos = $marcaciones->pluck('documento')->unique()->count();
        $contratistasUnicos = $marcaciones->pluck('contratista_id')->filter()->unique()->count();

        $contratistas = Contratista::query()
            ->select(['id', 'razon_social'])
            ->orderBy('razon_social')
            ->get()
            ->map(fn (Contratista $c): array => [
                'id' => $c->id,
                'nombre' => $c->razon_social,
            ])
            ->values();

        $ubicaciones = Ubicacion::query()
            ->where('activa', true)
            ->orderBy('nombre')
            ->get()
            ->map(fn (Ubicacion $u): array => [
                'id' => $u->id,
                'nombre' => $u->nombre_completo,
            ])
            ->values();

        return Inertia::render('admin/packing/marcaciones/reporte', [
            'marcaciones' => $marcaciones,
            'turnos' => $turnos->map(fn (Turno $t): array => [
                'id' => $t->id,
                'nombre' => $t->nombre,
                'hora_inicio' => $t->hora_inicio?->format('H:i'),
                'hora_fin' => $t->hora_fin?->format('H:i'),
            ])->values(),
            'contratistas' => $contratistas,
            'ubicaciones' => $ubicaciones,
            'filters' => [
                'date_from' => $dateFrom?->toDateString() ?? '',
                'date_to' => $dateTo?->toDateString() ?? '',
                'contratista_ids' => $contratistaIds,
                'turno_id' => $turnoId ? (string) $turnoId : '',
            ],
            'kpis' => [
                'total' => $total,
                'trabajadores_unicos' => $trabajadoresUnicos,
                'contratistas_unicos' => $contratistasUnicos,
            ],
            'is_single_day' => $isSingleDay,
        ]);
    }

    public function export(PackingMarcacionesReportRequest $request): StreamedResponse
    {
        $validated = $request->validated();
        $dateFrom = $request->dateFrom();
        $dateTo = $request->dateTo();
        $contratistaIds = $request->contratistaIds();
        $turnoId = $request->turnoId();
        $isSingleDay = $request->isSingleDay();

        $query = MarcacionPacking::query()
            ->with(['trabajador.contratista', 'ubicacion']);

        if ($dateFrom) {
            $query->whereDate('marcado_en', '>=', $dateFrom->toDateString());
        }

        if ($dateTo) {
            $query->whereDate('marcado_en', '<=', $dateTo->toDateString());
        }

        if (! empty($contratistaIds)) {
            $query->whereHas('trabajador', function ($q) use ($contratistaIds): void {
                $q->whereIn('contratista_id', $contratistaIds);
            });
        }

        if ($isSingleDay && $dateFrom && $turnoId) {
            $turno = Turno::query()->where('id', $turnoId)->first();
            if ($turno) {
                $query->whereTime('marcado_en', '>=', $turno->hora_inicio->format('H:i:s'))
                    ->whereTime('marcado_en', '<=', $turno->hora_fin->format('H:i:s'));
            }
        }

        $marcaciones = $query
            ->orderByDesc('marcado_en')
            ->get()
            ->map(fn (MarcacionPacking $m): array => [
                'marcado_en' => $m->marcado_en?->format('Y-m-d H:i:s'),
                'trabajador' => $m->trabajador?->nombre_completo ?? '-',
                'documento' => $m->trabajador?->documento ?? '-',
                'contratista' => $m->trabajador?->contratista?->razon_social ?? '-',
                'numero_serie' => $m->numero_serie_snapshot,
                'codigo_qr' => $m->codigo_qr_snapshot,
                'ubicacion' => $m->ubicacion?->nombre ?? $m->ubicacion_texto ?? '-',
                'device_id' => $m->device_id ?? '-',
            ])
            ->values();

        $export = new PackingMarcacionesReportExport(
            data: $marcaciones->all(),
            dateFrom: $dateFrom?->toDateString() ?? '',
            dateTo: $dateTo?->toDateString() ?? '',
        );

        $writer = $export->build();
        $from = $dateFrom?->toDateString() ?? 'sin-fecha';
        $to = $dateTo?->toDateString() ?? 'sin-fecha';
        $filename = "reporte-marcaciones-packing-{$from}_a_{$to}.xlsx";

        $callback = function () use ($writer): void {
            $writer->save('php://output');
        };

        return new StreamedResponse($callback, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
