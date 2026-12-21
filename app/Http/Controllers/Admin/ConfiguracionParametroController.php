<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfiguracionParametroRequest;
use App\Models\ConfiguracionParametro;
use App\Models\Contratista;
use App\Models\Ubicacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConfiguracionParametroController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->input('search');

        $parametros = ConfiguracionParametro::query()
            ->with(['contratista', 'ubicacion'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('clave', 'like', "%{$search}%")
                        ->orWhere('descripcion', 'like', "%{$search}%");
                });
            })
            ->orderBy('clave')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/configuracion-parametros/index', [
            'parametros' => $parametros->through(fn ($p) => [
                'id' => $p->id,
                'clave' => $p->clave,
                'valor' => $p->valor,
                'descripcion' => $p->descripcion,
                'contratista_id' => $p->contratista_id,
                'contratista_nombre' => $p->contratista?->razon_social,
                'ubicacion_id' => $p->ubicacion_id,
                'ubicacion_nombre' => $p->ubicacion?->nombre,
                'turno_tipo' => $p->turno_tipo,
                'vigente_desde' => $p->vigente_desde?->format('d/m/Y') ?? '-',
                'vigente_hasta' => $p->vigente_hasta?->format('d/m/Y') ?? '-',
                'is_active' => $p->is_active,
                'created_at' => $p->created_at->format('d/m/Y H:i'),
            ]),
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/configuracion-parametros/create', [
            'contratistas' => Contratista::query()
                ->select(['id', 'razon_social'])
                ->orderBy('razon_social')
                ->get()
                ->map(fn (Contratista $c) => ['id' => $c->id, 'nombre' => $c->razon_social])
                ->values(),
            'ubicaciones' => Ubicacion::query()
                ->select(['id', 'nombre', 'padre_id'])
                ->orderBy('nombre')
                ->get()
                ->map(fn (Ubicacion $u) => ['id' => $u->id, 'nombre' => $u->nombre_completo ?? $u->nombre])
                ->values(),
        ]);
    }

    public function store(ConfiguracionParametroRequest $request): RedirectResponse
    {
        ConfiguracionParametro::create($request->validated());

        return redirect()->route('admin.configuracion-parametros.index')
            ->with('success', 'Parámetro creado exitosamente.');
    }

    public function edit(ConfiguracionParametro $configuracionParametro): Response
    {
        return Inertia::render('admin/configuracion-parametros/edit', [
            'parametro' => [
                'id' => $configuracionParametro->id,
                'clave' => $configuracionParametro->clave,
                'valor' => $configuracionParametro->valor,
                'descripcion' => $configuracionParametro->descripcion,
                'contratista_id' => $configuracionParametro->contratista_id,
                'ubicacion_id' => $configuracionParametro->ubicacion_id,
                'turno_tipo' => $configuracionParametro->turno_tipo,
                'vigente_desde' => $configuracionParametro->vigente_desde?->format('Y-m-d'),
                'vigente_hasta' => $configuracionParametro->vigente_hasta?->format('Y-m-d'),
                'is_active' => $configuracionParametro->is_active,
            ],
            'contratistas' => Contratista::query()
                ->select(['id', 'razon_social'])
                ->orderBy('razon_social')
                ->get()
                ->map(fn (Contratista $c) => ['id' => $c->id, 'nombre' => $c->razon_social])
                ->values(),
            'ubicaciones' => Ubicacion::query()
                ->select(['id', 'nombre', 'padre_id'])
                ->orderBy('nombre')
                ->get()
                ->map(fn (Ubicacion $u) => ['id' => $u->id, 'nombre' => $u->nombre_completo ?? $u->nombre])
                ->values(),
        ]);
    }

    public function update(ConfiguracionParametroRequest $request, ConfiguracionParametro $configuracionParametro): RedirectResponse
    {
        $configuracionParametro->update($request->validated());

        return redirect()->route('admin.configuracion-parametros.index')
            ->with('success', 'Parámetro actualizado exitosamente.');
    }

    public function destroy(ConfiguracionParametro $configuracionParametro): RedirectResponse
    {
        $configuracionParametro->delete();

        return redirect()->route('admin.configuracion-parametros.index')
            ->with('success', 'Parámetro eliminado exitosamente.');
    }

    public function toggle(ConfiguracionParametro $configuracionParametro): RedirectResponse
    {
        $configuracionParametro->update(['is_active' => ! $configuracionParametro->is_active]);

        return back()->with('success', 'Estado del parámetro actualizado.');
    }
}
