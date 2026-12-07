<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ValidarDotacionRequest;
use App\Http\Resources\TurnoResource;
use App\Models\Contratista;
use App\Models\ControlAccessLog;
use App\Models\Trabajador;
use App\Models\Turno;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class TurnoApiController extends Controller
{
    public function index()
    {
        $timezone = config('app.timezone', 'America/Santiago');
        $fecha = request('fecha', now($timezone)->toDateString());

        $turnos = Turno::query()
            ->where('fecha', $fecha)
            ->where('activo', true)
            ->orderBy('hora_inicio')
            ->orderBy('nombre')
            ->get();

        return response()->json([
            'fecha' => $fecha,
            'turnos' => TurnoResource::collection($turnos),
        ]);
    }

    public function validarDotacion(ValidarDotacionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $timezone = config('app.timezone', 'America/Santiago');

        $turno = Turno::query()
            ->where('id', $validated['turno_id'])
            ->first();

        if (! $turno instanceof Turno) {
            return response()->json([
                'message' => 'Turno no encontrado.',
                'errors' => [
                    'turno_id' => ['No existe un turno configurado con el identificador "'.$validated['turno_id'].'".'],
                ],
            ], 404);
        }

        $fecha = Carbon::parse($validated['fecha'], $timezone)->startOfDay();
        $horaInicio = $turno->hora_inicio?->format('H:i:s');
        $horaFin = $turno->hora_fin?->format('H:i:s');

        if (! $horaInicio) {
            return response()->json([
                'message' => 'El turno no tiene hora de inicio definida.',
                'errors' => [
                    'turno' => ['El turno "'.$turno->nombre.'" no tiene hora de inicio configurada, no se puede calcular la ventana de validación.'],
                ],
            ], 422);
        }

        $inicio = Carbon::parse("{$fecha->toDateString()} {$horaInicio}", $timezone);
        $desde = $inicio->copy()->subMinutes(75);

        $personalIds = ControlAccessLog::query()
            ->whereBetween('primera_entrada', [$desde, $inicio])
            ->whereNotNull('primera_entrada')
            ->pluck('personal_id')
            ->unique()
            ->values()
            ->all();

        $registradasPorContratista = $this->atribuirContratistas($personalIds);

        $personal = $turno->personal_por_contratista ?? [];
        $detalle = [];
        $parametrizadaTotal = 0;
        $registradaTotal = 0;
        $noAtribuido = $registradasPorContratista['no_atribuido'] ?? 0;
        unset($registradasPorContratista['no_atribuido']);

        foreach ($personal as $item) {
            $contratistaId = $item['contratista_id'] ?? null;
            $cantidad = (int) ($item['cantidad'] ?? 0);
            $registrada = (int) ($registradasPorContratista[$contratistaId] ?? 0);

            $contratista = $contratistaId
                ? Contratista::query()->where('id', $contratistaId)->value('razon_social')
                : null;

            $detalle[] = [
                'contratista_id' => $contratistaId,
                'contratista_nombre' => $contratista ?? 'Sin contratista',
                'parametrizada' => $cantidad,
                'registrada' => $registrada,
                'diferencia' => $registrada - $cantidad,
                'cumple' => $registrada >= $cantidad,
            ];

            $parametrizadaTotal += $cantidad;
            $registradaTotal += $registrada;
        }

        $diferenciaTotal = $registradaTotal - $parametrizadaTotal;
        $cumple = $registradaTotal >= $parametrizadaTotal && collect($detalle)->every(fn (array $d) => $d['cumple']);

        return response()->json([
            'turno' => [
                'id' => $turno->id,
                'nombre' => $turno->nombre,
                'fecha' => $turno->fecha?->toDateString(),
                'hora_inicio' => $turno->hora_inicio?->format('H:i'),
                'hora_fin' => $turno->hora_fin?->format('H:i'),
            ],
            'ventana' => [
                'desde' => $desde->format('Y-m-d\TH:i:sP'),
                'hasta' => $inicio->format('Y-m-d\TH:i:sP'),
                'minutos_antes_inicio' => 75,
            ],
            'dotacion_parametrizada' => $parametrizadaTotal,
            'dotacion_registrada' => $registradaTotal,
            'diferencia' => $diferenciaTotal,
            'cumple' => (bool) $cumple,
            'no_atribuido' => (int) $noAtribuido,
            'detalle' => array_values($detalle),
        ]);
    }

    /**
     * Atribuye cada personal_id a un contratista.
     *
     * @return array{no_atribuido: int, [int]: int}
     */
    private function atribuirContratistas(array $personalIds): array
    {
        $conteo = ['no_atribuido' => 0];

        foreach ($personalIds as $personalId) {
            $contratistaId = null;

            $trabajador = Trabajador::query()->find($personalId);
            if ($trabajador instanceof Trabajador && $trabajador->contratista_id) {
                $contratistaId = $trabajador->contratista_id;
            }

            if (! $contratistaId) {
                $log = ControlAccessLog::query()
                    ->where('personal_id', $personalId)
                    ->whereNotNull('departamento')
                    ->orderBy('primera_entrada', 'desc')
                    ->first();

                if ($log instanceof ControlAccessLog && $log->departamento) {
                    $contratista = Contratista::query()
                        ->where(function ($query) use ($log): void {
                            $query->where('razon_social', 'like', $log->departamento.'%')
                                ->orWhere('nombre_fantasia', 'like', $log->departamento.'%');
                        })
                        ->first();

                    if ($contratista instanceof Contratista) {
                        $contratistaId = $contratista->id;
                    }
                }
            }

            if ($contratistaId) {
                $conteo[$contratistaId] = ($conteo[$contratistaId] ?? 0) + 1;
            } else {
                $conteo['no_atribuido'] += 1;
            }
        }

        return $conteo;
    }
}
