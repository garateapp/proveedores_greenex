<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ConfiguracionParametroController;
use App\Http\Controllers\Admin\CostoManoObraReportController;
use App\Http\Controllers\Admin\PackingAttendanceReportController;
use App\Http\Controllers\Admin\PackingMarcacionController;
use App\Http\Controllers\Admin\PackingMarcacionesReportController;
use App\Http\Controllers\Admin\PackingTarjetaAsignacionController;
use App\Http\Controllers\Admin\PackingTarjetaController;
use App\Http\Controllers\Admin\PlantillaDocumentoTrabajadorController;
use App\Http\Controllers\Admin\TransferenciaTrabajadorController;
use App\Http\Controllers\Admin\TurnoController;
use App\Http\Controllers\CentroCargaController;
use App\Http\Controllers\ContratistaDashboardController;
use App\Http\Controllers\ContratistaRegistrationController;
use App\Http\Controllers\CuadraturaAsistenciaController;
use App\Http\Controllers\DocumentoTrabajadorFirmaController;
use App\Http\Controllers\FiltroGarateController;
use App\Http\Controllers\FiltroGarateReporteController;
use App\Http\Controllers\PackingSyncController;
use App\Http\Controllers\ReporteSalidaPlantaController;
use App\Http\Controllers\TrabajadorDocumentacionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

// Registro público de contratistas
Route::middleware('guest')->group(function () {
    Route::get('contratistas/registro', [ContratistaRegistrationController::class, 'create'])->name('contratistas.registro');
    Route::post('contratistas/registro', [ContratistaRegistrationController::class, 'store']);
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard dinámico según rol
    Route::get('dashboard', [ContratistaDashboardController::class, 'index'])->name('dashboard');

    // Centro de carga documental de trabajadores
    Route::get('centro-carga', [CentroCargaController::class, 'index'])->name('centro-carga.index');
    Route::get('centro-carga/trabajadores', [CentroCargaController::class, 'searchTrabajadores'])->name('centro-carga.trabajadores.search');
    Route::get('centro-carga/trabajadores/{trabajador}/requerimientos', [CentroCargaController::class, 'requirements'])->name('centro-carga.trabajadores.requirements');
    Route::post('centro-carga/documentos', [\App\Http\Controllers\DocumentoTrabajadorController::class, 'storeFromCentroCarga'])->name('centro-carga.documentos.store');

    // Centro de carga documental de contratistas
    Route::get('centro-carga-contratistas', [CentroCargaController::class, 'contratistasIndex'])->name('centro-carga-contratistas.index');
    Route::get('centro-carga-contratistas/contratistas', [CentroCargaController::class, 'searchContratistas'])->name('centro-carga-contratistas.contratistas.search');
    Route::get('centro-carga-contratistas/contratistas/{contratista}/requerimientos', [CentroCargaController::class, 'contratistaRequirements'])->name('centro-carga-contratistas.contratistas.requirements');
    Route::post('centro-carga-contratistas/documentos', [\App\Http\Controllers\DocumentoController::class, 'storeFromCentroCargaContratista'])->name('centro-carga-contratistas.documentos.store');

    // Documentos del contratista (propios + de su personal)
    Route::get('contratistas/documentos', [ContratistaDashboardController::class, 'documentos'])->name('contratistas.documentos');

    // Gestión de trabajadores
    Route::get('trabajadores/documentacion/export', [TrabajadorDocumentacionController::class, 'export'])->name('trabajadores.documentacion.export');
    Route::get('trabajadores/documentacion', [TrabajadorDocumentacionController::class, 'index'])->name('trabajadores.documentacion');
    Route::resource('trabajadores', \App\Http\Controllers\TrabajadorController::class);
    Route::post('trabajadores/import', [\App\Http\Controllers\TrabajadorImportController::class, 'import'])->name('trabajadores.import');
    Route::get('trabajadores/template/download', [\App\Http\Controllers\TrabajadorImportController::class, 'downloadTemplate'])->name('trabajadores.template');
    Route::patch('trabajadores/{trabajador}/estado', [\App\Http\Controllers\TrabajadorController::class, 'toggleEstado'])->name('trabajadores.toggle-estado');
    Route::post('trabajadores/{trabajador}/documentos', [\App\Http\Controllers\DocumentoTrabajadorController::class, 'store'])->name('trabajadores.documentos.store');
    Route::get('trabajadores/{trabajador}/firmas-documentos', [DocumentoTrabajadorFirmaController::class, 'index'])->name('trabajadores.firmas.index');
    Route::get('trabajadores/{trabajador}/firmas-documentos/{plantillaDocumentoTrabajador}/create', [DocumentoTrabajadorFirmaController::class, 'create'])->name('trabajadores.firmas.create');
    Route::post('trabajadores/{trabajador}/firmas-documentos/{plantillaDocumentoTrabajador}', [DocumentoTrabajadorFirmaController::class, 'store'])->name('trabajadores.firmas.store');
    Route::get('documentos-trabajadores/{documentoTrabajador}/preview', [\App\Http\Controllers\DocumentoTrabajadorController::class, 'preview'])->name('documentos-trabajadores.preview');
    Route::get('documentos-trabajadores/{documentoTrabajador}/download', [\App\Http\Controllers\DocumentoTrabajadorController::class, 'download'])->name('documentos-trabajadores.download');
    Route::post('documentos-trabajadores/{documentoTrabajador}/approve', [\App\Http\Controllers\DocumentoTrabajadorController::class, 'approve'])->name('documentos-trabajadores.approve');
    Route::post('documentos-trabajadores/{documentoTrabajador}/reject', [\App\Http\Controllers\DocumentoTrabajadorController::class, 'reject'])->name('documentos-trabajadores.reject');

    // Gestión de faenas
    Route::resource('faenas', \App\Http\Controllers\FaenaController::class);
    Route::post('faenas/{faena}/trabajadores', [\App\Http\Controllers\FaenaController::class, 'assignTrabajador'])->name('faenas.assign');
    Route::delete('faenas/{faena}/trabajadores/{trabajador}', [\App\Http\Controllers\FaenaController::class, 'unassignTrabajador'])->name('faenas.unassign');
    Route::post('faenas/{faena}/contratistas', [\App\Http\Controllers\FaenaController::class, 'storeContratista'])->name('faenas.contratistas.store');
    Route::delete('faenas/{faena}/contratistas/{contratista}', [\App\Http\Controllers\FaenaController::class, 'destroyContratista'])->name('faenas.contratistas.destroy');

    // Gestión de documentos
    Route::resource('documentos', \App\Http\Controllers\DocumentoController::class)->only(['index', 'create', 'store']);
    Route::get('documentos/aprobaciones', [\App\Http\Controllers\DocumentoController::class, 'approvals'])
        ->name('documentos.aprobaciones');
    Route::get('documentos/{documento}/preview', [\App\Http\Controllers\DocumentoController::class, 'preview'])->name('documentos.preview');
    Route::get('documentos/{documento}/download', [\App\Http\Controllers\DocumentoController::class, 'download'])->name('documentos.download');
    Route::post('documentos/{documento}/approve', [\App\Http\Controllers\DocumentoController::class, 'approve'])->name('documentos.approve');
    Route::post('documentos/{documento}/reject', [\App\Http\Controllers\DocumentoController::class, 'reject'])->name('documentos.reject');

    // Admin: Gestión de tipos de documentos
    Route::resource('tipo-documentos', \App\Http\Controllers\TipoDocumentoController::class)->middleware('can:viewAny,App\Models\TipoDocumento');
    Route::resource('admin/plantillas-documentos-trabajador', PlantillaDocumentoTrabajadorController::class)
        ->except(['show'])
        ->parameters(['plantillas-documentos-trabajador' => 'plantillaDocumentoTrabajador'])
        ->middleware('admin')
        ->names('admin.plantillas-documentos-trabajador');
    Route::resource('tipo-faenas', \App\Http\Controllers\TipoFaenaController::class)
        ->except(['show'])
        ->middleware('admin');

    // Control de Asistencia
    Route::get('asistencias', [\App\Http\Controllers\AsistenciaController::class, 'index'])->name('asistencias.index');
    Route::get('asistencias/create', [\App\Http\Controllers\AsistenciaController::class, 'create'])->name('asistencias.create');
    Route::post('asistencias', [\App\Http\Controllers\AsistenciaController::class, 'store'])->name('asistencias.store');
    Route::post('asistencias/bulk', [\App\Http\Controllers\AsistenciaController::class, 'storeBulk'])->name('asistencias.bulk');
    Route::get('asistencias/export', [\App\Http\Controllers\AsistenciaController::class, 'export'])->name('asistencias.export');

    // Packing - Consulta de marcaciones para portal
    Route::get('packing/marcaciones', [PackingMarcacionController::class, 'index'])->name('packing.marcaciones.index');

    // Herramientas
    Route::get('herramientas/cuadratura-asistencia', [CuadraturaAsistenciaController::class, 'index'])->name('herramientas.cuadratura-asistencia.index');
    Route::post('herramientas/cuadratura-asistencia', [CuadraturaAsistenciaController::class, 'extract'])->name('herramientas.cuadratura-asistencia.extract');
    Route::get('herramientas/reporte-filtro-garate', [FiltroGarateReporteController::class, 'index'])->name('herramientas.reporte-filtro-garate.index');
    Route::get('herramientas/reporte-salida-planta', [ReporteSalidaPlantaController::class, 'index'])->name('herramientas.reporte-salida-planta.index');

    // Centro de Ayuda
    Route::get('ayuda', [\App\Http\Controllers\HelpDocumentController::class, 'index'])->name('ayuda.index');
    Route::get('ayuda/crear', [\App\Http\Controllers\HelpDocumentController::class, 'create'])->name('ayuda.create');
    Route::post('ayuda', [\App\Http\Controllers\HelpDocumentController::class, 'store'])->name('ayuda.store');
    Route::get('ayuda/{helpDocument}/descargar', [\App\Http\Controllers\HelpDocumentController::class, 'download'])->name('ayuda.download');
    Route::delete('ayuda/{helpDocument}', [\App\Http\Controllers\HelpDocumentController::class, 'destroy'])->name('ayuda.destroy');

    // Estados de Pago
    Route::get('estados-pago', [\App\Http\Controllers\EstadoPagoController::class, 'index'])->name('estados-pago.index');
    Route::get('estados-pago/create', [\App\Http\Controllers\EstadoPagoController::class, 'create'])->name('estados-pago.create');
    Route::get('estados-pago/{estadoPago}', [\App\Http\Controllers\EstadoPagoController::class, 'show'])->name('estados-pago.show');
    Route::post('estados-pago', [\App\Http\Controllers\EstadoPagoController::class, 'store'])->name('estados-pago.store');
    Route::delete('estados-pago/{estadoPago}', [\App\Http\Controllers\EstadoPagoController::class, 'destroy'])->name('estados-pago.destroy');
    Route::patch('estados-pago/{estadoPago}/estado', [\App\Http\Controllers\EstadoPagoController::class, 'updateEstado'])->name('estados-pago.update-estado');

    // Admin: Gestión de Usuarios y Contratistas
    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::prefix('packing')->name('packing.')->group(function () {
            Route::get('tarjetas', [PackingTarjetaController::class, 'index'])->name('tarjetas.index');
            Route::get('tarjetas/export', [PackingTarjetaController::class, 'export'])->name('tarjetas.export');
            Route::post('tarjetas', [PackingTarjetaController::class, 'store'])->name('tarjetas.store');
            Route::post('tarjetas/{tarjeta}/asignaciones', [PackingTarjetaAsignacionController::class, 'store'])->name('tarjetas.asignaciones.store');
            Route::delete('tarjetas/{tarjeta}/asignaciones', [PackingTarjetaAsignacionController::class, 'destroy'])->name('tarjetas.asignaciones.destroy');
            Route::post('tarjetas/{tarjeta}/administrador', [PackingTarjetaController::class, 'assignAdmin'])->name('tarjetas.administrador.store');
            Route::delete('tarjetas/{tarjeta}/administrador', [PackingTarjetaController::class, 'revokeAdmin'])->name('tarjetas.administrador.destroy');
            Route::patch('tarjetas/{tarjeta}/trabajador/autorizado-multiples', [PackingTarjetaController::class, 'toggleAutorizadoMultiples'])->name('tarjetas.trabajador.autorizado-multiples');
            Route::patch('tarjetas/{tarjeta}/trabajador/dieta-hipocalorica', [PackingTarjetaController::class, 'toggleDietaHipocalorica'])->name('tarjetas.trabajador.dieta-hipocalorica');
            Route::get('marcaciones', [PackingMarcacionController::class, 'index'])->name('marcaciones.index');
            Route::get('marcaciones/reporte', [PackingMarcacionesReportController::class, 'index'])->name('marcaciones.reporte.index');
            Route::get('marcaciones/reporte/export', [PackingMarcacionesReportController::class, 'export'])->name('marcaciones.reporte.export');
            Route::get('asistencia-reporte', [PackingAttendanceReportController::class, 'index'])->name('asistencia-reporte.index');
            Route::get('asistencia-reporte/export', [PackingAttendanceReportController::class, 'export'])->name('asistencia-reporte.export');
            Route::post('sync', [PackingSyncController::class, 'store'])->name('sync.store');
        });

        // GaratePass: catálogos y consulta de vales
        // El alta y la edición ocurren en un diálogo sobre el listado, por eso
        // no existen páginas create/edit propias.
        Route::resource('centros-costo', \App\Http\Controllers\Admin\CentroCostoController::class, ['except' => ['show', 'create', 'edit']])
            ->parameters(['centros-costo' => 'centroCosto']);
        Route::get('garatepass/vales-lote', [\App\Http\Controllers\Admin\ValeLoteController::class, 'index'])->name('garatepass.vales-lote.index');
        Route::get('garatepass/tickets', [\App\Http\Controllers\Admin\TicketEmitidoReporteController::class, 'index'])->name('garatepass.tickets.index');

        Route::post('turnos/clone', [TurnoController::class, 'cloneFromDate'])->name('turnos.clone');
        Route::resource('turnos', TurnoController::class)
            ->except(['create', 'edit', 'show']);

        // Gestión de ubicaciones
        Route::resource('ubicaciones', \App\Http\Controllers\Admin\UbicacionController::class)
            ->parameters(['ubicaciones' => 'ubicacion'])
            ->except(['create', 'edit', 'show']);
        Route::get('ubicaciones/template', [\App\Http\Controllers\Admin\UbicacionImportController::class, 'template'])->name('ubicaciones.template');
        Route::post('ubicaciones/import', [\App\Http\Controllers\Admin\UbicacionImportController::class, 'import'])->name('ubicaciones.import');
        Route::post('ubicaciones/{ubicacion}/toggle-activa', [\App\Http\Controllers\Admin\UbicacionController::class, 'toggleActiva'])->name('ubicaciones.toggle-activa');

        // Gestión de usuarios
        Route::resource('users', \App\Http\Controllers\Admin\UserManagementController::class);

        // Configuración de parámetros (items de gasto)
        Route::resource('configuracion-parametros', ConfiguracionParametroController::class)
            ->except(['show'])
            ->middleware('can:configurarParametros');

        // Traspaso masivo de trabajadores entre contratistas (antes del resource para evitar conflicto)
        Route::prefix('contratistas')->name('contratistas.')->group(function () {
            Route::get('transferencia', [TransferenciaTrabajadorController::class, 'create'])->name('transferencia');
            Route::get('transferencia/trabajadores', [TransferenciaTrabajadorController::class, 'trabajadores'])->name('transferencia.trabajadores');
            Route::post('transferencia/preview', [TransferenciaTrabajadorController::class, 'preview'])->name('transferencia.preview');
            Route::post('transferencia', [TransferenciaTrabajadorController::class, 'store'])->name('transferencia.store');
        });

        // Gestión de contratistas
        Route::resource('contratistas', \App\Http\Controllers\Admin\ContratistaManagementController::class);
    });

    // Reporte de costo de mano de obra (usa gate configurarParametros, no requiere middleware admin)
    Route::prefix('admin/reportes')->name('admin.reportes.')->middleware('can:configurarParametros')->group(function () {
        Route::get('costo-mano-obra', [CostoManoObraReportController::class, 'index'])
            ->name('costo-mano-obra.index');
        Route::get('costo-mano-obra/export', [CostoManoObraReportController::class, 'export'])
            ->name('costo-mano-obra.export');
    });

    // Filtro Garate — panel web
    Route::prefix('filtro-garate')->name('filtro-garate.')->middleware('admin')->group(function () {
        Route::get('/', [FiltroGarateController::class, 'dashboard'])->name('dashboard');
        Route::get('escaneos', [FiltroGarateController::class, 'escaneos'])->name('escaneos');
        Route::get('filtros', [FiltroGarateController::class, 'filtros'])->name('filtros');
        Route::post('filtros', [FiltroGarateController::class, 'storeFiltro'])->name('filtros.store');
        Route::put('filtros/{filtro}', [FiltroGarateController::class, 'updateFiltro'])->name('filtros.update');
        Route::get('dispositivos', [FiltroGarateController::class, 'dispositivos'])->name('dispositivos');
        Route::post('dispositivos', [FiltroGarateController::class, 'storeDispositivo'])->name('dispositivos.store');
        Route::put('dispositivos/{dispositivo}', [FiltroGarateController::class, 'updateDispositivo'])->name('dispositivos.update');
    });
});

require __DIR__.'/settings.php';
