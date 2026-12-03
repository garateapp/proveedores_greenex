<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\AsistenciaSinMarcaRequest;
use App\Models\ControlAccessLog;
use App\Models\MarcacionPacking;
use App\Models\Trabajador;
use App\Models\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
class AsistenciaSinMarcaController extends Controller
{
    public function __invoke(AsistenciaSinMarcaRequest $request): JsonResponse
    {
        $date = $request->reportDate();
        $timezone = config('app.timezone', 'America/Santiago');

        $turno = $request->validated('turno_id')
            ? Turno::findOrFail($request->validated('turno_id'))
            : $this->turnoActivo($date, $timezone);

        if (! $turno) {
            return response()->json([
                'message' => 'No se encontró turno activo para la fecha indicada.',
                'data' => [],
            ], 404);
        }

        [$inicio, $fin] = $this->turnoWindow($turno, $timezone);
        $ubicacionIds = $turno->ubicaciones->pluck('id')->filter()->values()->all();

        $controlPersonalIds = ControlAccessLog::query()
            ->whereBetween('primera_entrada', [$inicio, $fin])
            ->pluck('personal_id')
            ->unique()
            ->values()
                    ->all();
            Log::info('Control Personal IDs: ' . $inicio . ' - ' . $fin . ' => ' . implode(', ', $controlPersonalIds));

        if (empty($controlPersonalIds)) {
            return response()->json([
                'turno' => $this->formatTurno($turno),
                'total' => 0,
                'data' => [],
            ]);
        }

        $marcadosIds = MarcacionPacking::query()
            ->whereBetween('marcado_en', [$inicio, $fin])
            ->when(! empty($ubicacionIds), fn ($q) => $q->whereIn('ubicacion_id', $ubicacionIds))
            ->pluck('trabajador_id')
            ->unique()
            ->values()
            ->all();

        $sinMarcaIds = array_diff($controlPersonalIds, $marcadosIds);

        if (empty($sinMarcaIds)) {
            return response()->json([
                'turno' => $this->formatTurno($turno),
                'total' => 0,
                'data' => [],
            ]);
        }

        $data = Trabajador::query()
            ->whereIn('id', $sinMarcaIds)
            ->with('contratista')
            ->orderBy('nombre')
            ->orderBy('apellido')
            ->get()
            ->map(fn (Trabajador $t) => [
                'id' => $t->id,
                'documento' => $t->documento,
                'nombre' => $t->nombre_completo,
                'contratista' => $t->contratista?->razon_social,
            ]);

        return response()->json([
            'turno' => $this->formatTurno($turno),
            'total' => $data->count(),
            'data' => $data,
        ]);
    }

    private function turnoActivo(Carbon $date, string $timezone): ?Turno
    {
        $now = now($timezone);
        $hoy = $now->toDateString();

        if ($date->toDateString() !== $hoy) {
            return null;
        }

        return Turno::query()
            ->where('fecha', $hoy)
            ->where('activo', true)
            ->get()
            ->first(function (Turno $turno) use ($now, $timezone): bool {
                [$inicio, $fin] = $this->turnoWindow($turno, $timezone);

                return $now->gte($inicio) && $now->lt($fin);
            });
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function turnoWindow(Turno $turno, string $timezone): array
    {
        $turnoDate = $turno->fecha?->toDateString();
        $horaInicio = $turno->hora_inicio?->format('H:i:s');
        $horaFin = $turno->hora_fin?->format('H:i:s');

        $inicio = Carbon::parse("{$turnoDate} {$horaInicio}", $timezone)->subMinutes(75);
        $fin = Carbon::parse("{$turnoDate} {$horaFin}", $timezone)->addMinutes(75);

        if ($fin->lte($inicio)) {
            $fin->addDay();
        }

        return [$inicio, $fin];
    }

    private function formatTurno(Turno $turno): array
    {
        return [
            'id' => $turno->id,
            'nombre' => $turno->nombre,
            'fecha' => $turno->fecha?->toDateString(),
            'hora_inicio' => $turno->hora_inicio?->format('H:i'),
            'hora_fin' => $turno->hora_fin?->format('H:i'),
        ];
    }
}
