<?php

namespace App\Services;

use App\Models\DocumentoTrabajador;
use App\Models\TipoDocumento;
use App\Models\Trabajador;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class MatrizDocumentacionService
{
    private const DIAS_MAXIMOS_MENSUAL = 30;

    private const POR_PAGINA = 15;

    public function build(array $filtros, bool $esAdmin): array
    {
        $tiposDocumentos = $this->tiposDocumentosRequeridos();
        $tipoIds = $tiposDocumentos->pluck('id')->all();
        $ahora = now();

        $trabajadores = $this->queryTrabajadores($filtros, $esAdmin)
            ->paginate(self::POR_PAGINA)
            ->withQueryString();

        $trabajadorIds = $trabajadores->pluck('id')->all();
        $documentos = $this->documentosPorTrabajador($trabajadorIds, $tipoIds);

        $trabajadores->through(
            fn (Trabajador $trabajador) => $this->buildFila($trabajador, $tiposDocumentos, $documentos, $ahora),
        );

        $filas = $trabajadores->getCollection();

        return [
            'tipos_documentos' => $tiposDocumentos->values()->all(),
            'trabajadores' => $trabajadores,
            'resumen' => [
                'en_pagina' => $filas->count(),
                'completos' => $filas->filter(fn (array $fila) => $fila['faltantes'] === 0)->count(),
                'con_faltantes' => $filas->filter(fn (array $fila) => $fila['faltantes'] > 0)->count(),
            ],
        ];
    }

    public function buildExport(array $filtros, bool $esAdmin): array
    {
        $tiposDocumentos = $this->tiposDocumentosRequeridos();
        $tipoIds = $tiposDocumentos->pluck('id')->all();
        $ahora = now();

        $trabajadores = $this->queryTrabajadores($filtros, $esAdmin)->get();
        $documentos = $this->documentosPorTrabajador($trabajadores->pluck('id')->all(), $tipoIds);

        $filas = $trabajadores->map(
            fn (Trabajador $trabajador) => $this->buildFila($trabajador, $tiposDocumentos, $documentos, $ahora),
        );

        return [
            'tipos_documentos' => $tiposDocumentos->values()->all(),
            'filas' => $filas->all(),
        ];
    }

    private function queryTrabajadores(array $filtros, bool $esAdmin): Builder
    {
        $search = trim((string) ($filtros['search'] ?? ''));
        $contratistaId = $filtros['contratista_id'] ?? null;

        return Trabajador::query()
            ->select(['id', 'documento', 'nombre', 'apellido', 'estado', 'contratista_id'])
            ->with('contratista:id,razon_social')
            ->when($contratistaId !== null, fn (Builder $query) => $query->where('contratista_id', $contratistaId))
            ->when($contratistaId === null && ! $esAdmin, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('nombre', 'like', "%{$search}%")
                        ->orWhere('apellido', 'like', "%{$search}%")
                        ->orWhere('documento', 'like', "%{$search}%");
                });
            })
            ->when($filtros['estado'] ?? null, fn (Builder $query, string $estado) => $query->where('estado', $estado))
            ->orderBy('apellido')
            ->orderBy('nombre');
    }

    private function buildFila(
        Trabajador $trabajador,
        Collection $tiposDocumentos,
        Collection $documentos,
        CarbonInterface $ahora,
    ): array {
        $celdas = [];
        $faltantes = 0;

        foreach ($tiposDocumentos as $tipo) {
            $documento = $documentos->get("{$trabajador->id}:{$tipo['id']}");
            $celda = $this->buildCelda(
                documento: $documento,
                tipo: $tipo,
                contratistaTrabajadorId: (int) $trabajador->contratista_id,
                ahora: $ahora,
            );

            $celdas[(string) $tipo['id']] = $celda;

            if ($celda['estado'] !== 'vigente') {
                $faltantes++;
            }
        }

        return [
            'id' => $trabajador->id,
            'documento' => $trabajador->documento,
            'nombre_completo' => trim("{$trabajador->nombre} {$trabajador->apellido}"),
            'estado' => $trabajador->estado,
            'contratista' => [
                'id' => $trabajador->contratista?->id,
                'razon_social' => $trabajador->contratista?->razon_social,
            ],
            'celdas' => $celdas,
            'total' => $tiposDocumentos->count(),
            'vigentes' => $tiposDocumentos->count() - $faltantes,
            'faltantes' => $faltantes,
        ];
    }

    private function tiposDocumentosRequeridos(): Collection
    {
        return TipoDocumento::query()
            ->active()
            ->where('es_documento_trabajador', true)
            ->where('es_obligatorio', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'codigo', 'periodicidad'])
            ->map(fn (TipoDocumento $tipo) => [
                'id' => (int) $tipo->id,
                'nombre' => $tipo->nombre,
                'codigo' => $tipo->codigo,
                'periodicidad' => $tipo->periodicidad,
            ]);
    }

    private function documentosPorTrabajador(array $trabajadorIds, array $tipoIds): Collection
    {
        if ($trabajadorIds === [] || $tipoIds === []) {
            return collect();
        }

        return DocumentoTrabajador::query()
            ->whereIn('trabajador_id', $trabajadorIds)
            ->whereIn('tipo_documento_id', $tipoIds)
            ->where('es_ultima_version', true)
            ->with(['cargadoPor:id,contratista_id', 'firmadoPor:id,contratista_id'])
            ->get()
            ->keyBy(fn (DocumentoTrabajador $documento) => "{$documento->trabajador_id}:{$documento->tipo_documento_id}");
    }

    private function buildCelda(
        ?DocumentoTrabajador $documento,
        array $tipo,
        int $contratistaTrabajadorId,
        CarbonInterface $ahora,
    ): array {
        if ($documento === null) {
            return [
                'estado' => 'faltante',
                'motivo' => 'Sin documento cargado',
                'documento_id' => null,
                'fecha' => null,
                'fecha_vencimiento' => null,
            ];
        }

        $base = [
            'documento_id' => (int) $documento->id,
            'fecha' => null,
            'fecha_vencimiento' => $documento->fecha_vencimiento?->format('d/m/Y'),
        ];

        if ($contratistaTrabajadorId <= 0) {
            return [...$base, 'estado' => 'faltante', 'motivo' => 'El trabajador no tiene contratista actual'];
        }

        $contratistaDocumento = $documento->contratista_id
            ?? $documento->cargadoPor?->contratista_id
            ?? $documento->firmadoPor?->contratista_id;

        if ($contratistaDocumento === null || (int) $contratistaDocumento !== $contratistaTrabajadorId) {
            return [...$base, 'estado' => 'otro_contratista', 'motivo' => 'Documento de un contratista anterior o distinto'];
        }

        if ($documento->estado === 'rechazado') {
            return [...$base, 'estado' => 'rechazado', 'motivo' => 'Documento rechazado'];
        }

        if ($documento->estado !== 'aprobado') {
            return [...$base, 'estado' => 'pendiente_validacion', 'motivo' => 'Pendiente de aprobación'];
        }

        if (
            $documento->fecha_vencimiento !== null
            && $documento->fecha_vencimiento->lessThan($ahora->copy()->startOfDay())
        ) {
            return [...$base, 'estado' => 'vencido', 'motivo' => 'Documento vencido'];
        }

        $referencia = $documento->validado_at ?? $documento->firmado_at ?? $documento->created_at;
        $base['fecha'] = $referencia?->format('d/m/Y');

        if (
            $tipo['periodicidad'] === 'mensual'
            && $referencia !== null
            && $referencia->lessThan($ahora->copy()->subDays(self::DIAS_MAXIMOS_MENSUAL))
        ) {
            return [...$base, 'estado' => 'vencido', 'motivo' => 'Documento mensual con más de 30 días'];
        }

        return [...$base, 'estado' => 'vigente', 'motivo' => 'Vigente'];
    }
}
