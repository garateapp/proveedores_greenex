<?php

namespace App\Http\Controllers;

use App\Models\DeviceToken;
use App\Models\Filter;
use App\Models\Scan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class FiltroGarateController extends Controller
{
    public function dashboard(Request $request)
    {
        $dia = $request->dia ?? now()->toDateString();
        $diaStart = Carbon::parse($dia)->startOfDay();
        $diaEnd = Carbon::parse($dia)->endOfDay();

        $total = Scan::whereBetween('scanned_at', [$diaStart, $diaEnd])->count();
        $entradas = Scan::where('direction', 'entrada')
            ->whereBetween('scanned_at', [$diaStart, $diaEnd])
            ->count();
        $salidas = Scan::where('direction', 'salida')
            ->whereBetween('scanned_at', [$diaStart, $diaEnd])
            ->count();

        $porFiltro = Scan::whereBetween('scanned_at', [$diaStart, $diaEnd])
            ->join('filters', 'scans.filter_id', '=', 'filters.id')
            ->select('filters.name as filtro', \DB::raw('count(*) as total'))
            ->groupBy('filters.name')
            ->get();

        $ultimos = Scan::with('filter')
            ->whereBetween('scanned_at', [$diaStart, $diaEnd])
            ->latest('scanned_at')
            ->limit(10)
            ->get()
            ->map(fn ($s) => [
                'qr' => $s->qr_data,
                'tipo' => $s->direction,
                'filtroNombre' => $s->filter_name,
                'fecha' => $s->scanned_at,
                'direccionLabel' => $s->direction === 'entrada' ? 'ENT' : 'SAL',
                'direccionClass' => $s->direction === 'entrada' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800',
            ]);

        return Inertia::render('FiltroGarate/Dashboard', [
            'total' => $total,
            'entradas' => $entradas,
            'salidas' => $salidas,
            'porFiltro' => $porFiltro,
            'ultimos' => $ultimos,
            'dia' => $dia,
        ]);
    }

    public function escaneos(Request $request)
    {
        $query = Scan::with('filter')
            ->when($request->desde, fn ($q) => $q->where('scanned_at', '>=', $request->desde))
            ->when($request->hasta, fn ($q) => $q->where('scanned_at', '<=', $request->hasta))
            ->when($request->filtro, fn ($q) => $q->where('filter_id', $request->filtro))
            ->when($request->tipo, fn ($q) => $q->where('direction', $request->tipo))
            ->when($request->search, fn ($q) => $q->where('qr_data', 'like', "%{$request->search}%"))
            ->latest('scanned_at');

        $escaneos = $query->paginate(50)->withQueryString()
            ->through(fn ($s) => [
                'id' => $s->id,
                'qr' => $s->qr_data,
                'tipo' => $s->direction,
                'filtro' => $s->filter_id,
                'filtroNombre' => $s->filter_name,
                'fecha' => $s->scanned_at,
                'direccionLabel' => $s->direction === 'entrada' ? 'ENT' : 'SAL',
                'direccionClass' => $s->direction === 'entrada' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800',
            ]);

        $filtros = Filter::active()->orderBy('position')->get(['id', 'name']);

        return Inertia::render('FiltroGarate/Escaneos', [
            'escaneos' => $escaneos,
            'filtros' => $filtros,
            'filters' => $request->only(['desde', 'hasta', 'filtro', 'tipo', 'search']),
        ]);
    }

    public function filtros(Request $request)
    {
        $filtros = Filter::orderBy('position')->get();

        return Inertia::render('FiltroGarate/Filtros', [
            'filtros' => $filtros,
        ]);
    }

    public function dispositivos(Request $request)
    {
        $tokens = DeviceToken::orderBy('created_at', 'desc')->get();

        return Inertia::render('FiltroGarate/Dispositivos', [
            'tokens' => $tokens,
        ]);
    }

    public function storeFiltro(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20', Rule::unique('filters', 'code')],
            'position' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        Filter::create($validated);

        return redirect()->route('filtro-garate.filtros');
    }

    public function updateFiltro(Request $request, Filter $filtro)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20', Rule::unique('filters', 'code')->ignore($filtro->id)],
            'position' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $filtro->update($validated);

        return redirect()->route('filtro-garate.filtros');
    }

    public function storeDispositivo(Request $request)
    {
        $validated = $request->validate([
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $token = DeviceToken::create([
            'token' => bin2hex(random_bytes(32)),
            'device_name' => $validated['device_name'],
        ]);

        return Inertia::render('FiltroGarate/Dispositivos', [
            'tokens' => DeviceToken::orderBy('created_at', 'desc')->get(),
            'newToken' => $token->token,
        ]);
    }

    public function updateDispositivo(Request $request, DeviceToken $dispositivo)
    {
        $validated = $request->validate([
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $dispositivo->update($validated);

        return redirect()->route('filtro-garate.dispositivos');
    }
}
