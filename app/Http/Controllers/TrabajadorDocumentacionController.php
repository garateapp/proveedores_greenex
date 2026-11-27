<?php

namespace App\Http\Controllers;

use App\Exports\MatrizDocumentacionExport;
use App\Http\Requests\MatrizDocumentacionRequest;
use App\Models\Contratista;
use App\Services\MatrizDocumentacionService;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrabajadorDocumentacionController extends Controller
{
    public function __construct(private readonly MatrizDocumentacionService $matrizDocumentacionService) {}

    public function index(MatrizDocumentacionRequest $request): Response
    {
        $user = $request->user();
        $esAdmin = $user->isAdmin();

        $contratistaId = $this->contratistaId($request, $esAdmin);

        $matriz = $this->matrizDocumentacionService->build(
            filtros: $this->filtros($request, $contratistaId),
            esAdmin: $esAdmin,
        );

        $contratistas = $esAdmin
            ? Contratista::query()
                ->where('estado', 'activo')
                ->orderBy('razon_social')
                ->get(['id', 'razon_social'])
                ->map(fn (Contratista $contratista) => [
                    'value' => $contratista->id,
                    'label' => $contratista->razon_social,
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('trabajadores/documentacion', [
            ...$matriz,
            'filters' => [
                'search' => $request->string('search')->toString(),
                'estado' => $request->input('estado') ?? '',
                'contratista_id' => $request->input('contratista_id') ?? '',
            ],
            'contratistas' => $contratistas,
        ]);
    }

    public function export(MatrizDocumentacionRequest $request): StreamedResponse
    {
        $esAdmin = $request->user()->isAdmin();
        $contratistaId = $this->contratistaId($request, $esAdmin);

        $matriz = $this->matrizDocumentacionService->buildExport(
            filtros: $this->filtros($request, $contratistaId),
            esAdmin: $esAdmin,
        );

        $ahora = now();
        $writer = (new MatrizDocumentacionExport($matriz, $ahora->format('d/m/Y H:i')))->build();
        $filename = "matriz-documentacion-{$ahora->format('Y-m-d-His')}.xlsx";

        return new StreamedResponse(function () use ($writer): void {
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function contratistaId(MatrizDocumentacionRequest $request, bool $esAdmin): ?int
    {
        if (! $esAdmin) {
            return (int) $request->user()->contratista_id;
        }

        return $request->filled('contratista_id') ? (int) $request->input('contratista_id') : null;
    }

    private function filtros(MatrizDocumentacionRequest $request, ?int $contratistaId): array
    {
        return [
            'search' => $request->string('search')->toString() ?: null,
            'estado' => $request->input('estado') ?: null,
            'contratista_id' => $contratistaId,
        ];
    }
}
