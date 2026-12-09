<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreSalidaPlantaRequest;
use App\Models\SalidaPlanta;
use App\Models\TarjetaQr;
use Illuminate\Http\JsonResponse;

class SalidaPlantaController extends Controller
{
    public function store(StoreSalidaPlantaRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $timezone = config('app.timezone', 'America/Santiago');
        $ahora = now($timezone);

        $tarjeta = TarjetaQr::query()
            ->where('codigo_qr', $validated['codigo_qr'])
            ->first();

        if (! $tarjeta) {
            return response()->json([
                'ok' => false,
                'message' => 'No se encontró una tarjeta con el código QR indicado. Verifica el código e inténtalo nuevamente.',
                'error_code' => 'TARJETA_NO_ENCONTRADA',
            ], 404);
        }

        $ultimaSalida = SalidaPlanta::query()
            ->where('codigo_qr', $tarjeta->codigo_qr)
            ->latest('marcado_en')
            ->first();

        if ($ultimaSalida && $ultimaSalida->marcado_en) {
            $ultima = $ultimaSalida->marcado_en->copy()->setTimezone($timezone);
            $horasTranscurridas = $ultima->diffInMinutes($ahora) / 60;

            if ($horasTranscurridas < 6) {
                $proximaHora = $ultima->copy()->addHours(6);

                return response()->json([
                    'ok' => false,
                    'message' => 'Esta tarjeta ya registró una salida de planta recientemente. Debes esperar al menos 6 horas entre marcas. Podrás volver a marcar a partir de las '.$proximaHora->format('Y-m-d H:i:s').'.',
                    'error_code' => 'MARCA_DEMASIADO_PRONTO',
                    'ultima_salida' => $ultima->format('Y-m-d H:i:s'),
                    'proxima_marca_permitida' => $proximaHora->format('Y-m-d H:i:s'),
                ], 409);
            }
        }

        $salida = SalidaPlanta::query()->create([
            'tarjeta_qr_id' => $tarjeta->id,
            'codigo_qr' => $tarjeta->codigo_qr,
            'marcado_en' => $ahora,
        ]);

        $marcadoEn = $salida->marcado_en?->copy()->setTimezone($timezone);

        return response()->json([
            'ok' => true,
            'message' => 'Salida de planta registrada correctamente.',
            'data' => [
                'id' => $salida->id,
                'codigo_qr' => $salida->codigo_qr,
                'marcado_en' => $marcadoEn?->format('Y-m-d H:i:s'),
            ],
        ], 201);
    }
}
