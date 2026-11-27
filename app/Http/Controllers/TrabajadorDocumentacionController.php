<?php

namespace App\Http\Controllers;

use App\Http\Requests\MatrizDocumentacionRequest;
use App\Models\Contratista;
use App\Services\MatrizDocumentacionService;
use Inertia\Inertia;
use Inertia\Response;

class TrabajadorDocumentacionController extends Controller
{
    public function __construct(private readonly MatrizDocumentacionService $matrizDocumentacionService) {}

    public function index(MatrizDocumentacionRequest $request): Response
    {
        $user = $request->user();
        $esAdmin = $user->isAdmin();

        $contratistaId = $esAdmin
            ? ($request->filled('contratista_id') ? (int) $request->input('contratista_id') : null)
            : (int) $user->contratista_id;

        $matriz = $this->matrizDocumentacionService->build(
            filtros: [
                'search' => $request->string('search')->toString() ?: null,
                'estado' => $request->input('estado') ?: null,
                'contratista_id' => $contratistaId,
            ],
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
}
