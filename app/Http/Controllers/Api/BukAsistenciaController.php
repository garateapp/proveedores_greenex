<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BukAsistenciaRequest;
use App\Services\BukAsistenciaService;
use Illuminate\Http\JsonResponse;

class BukAsistenciaController extends Controller
{
    public function __construct(
        protected BukAsistenciaService $buk,
    ) {}

    public function asistenciaEmpresa(BukAsistenciaRequest $request): JsonResponse
    {
        $response = $this->buk->asistenciaEmpresa($request->validated());

        return response()->json(
            $this->buk->jsonBody($response),
            $response->status(),
            $response->headers()->all()
        );
    }

    public function obtenerRegistroAsistencia(BukAsistenciaRequest $request): JsonResponse
    {
        $response = $this->buk->obtenerRegistroAsistencia($request->validated());

        return response()->json(
            $this->buk->jsonBody($response),
            $response->status(),
            $response->headers()->all()
        );
    }

    public function inyectarRegistroAsistencia(BukAsistenciaRequest $request): JsonResponse
    {
        $response = $this->buk->inyectarRegistroAsistencia($request->validated());

        return response()->json(
            $this->buk->jsonBody($response),
            $response->status(),
            $response->headers()->all()
        );
    }

    public function obtenerInasistencias(BukAsistenciaRequest $request): JsonResponse
    {
        $response = $this->buk->obtenerInasistencias($request->validated());

        return response()->json(
            $this->buk->jsonBody($response),
            $response->status(),
            $response->headers()->all()
        );
    }

    public function clockings(BukAsistenciaRequest $request): JsonResponse
    {
        $response = $this->buk->clockings($request->validated());

        return response()->json(
            $this->buk->jsonBody($response),
            $response->status(),
            $response->headers()->all()
        );
    }
}
