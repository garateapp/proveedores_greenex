<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AsistenciaQrController;
use App\Http\Controllers\Api\AsistenciaSinMarcaController;
use App\Http\Controllers\Api\BukAsistenciaController;
use App\Http\Controllers\Api\ControlAccessLogIngestController;
use App\Http\Controllers\Api\SalidaPlantaController;
use App\Http\Controllers\Api\ScanController;
use App\Http\Controllers\Api\TarjetaQrMovimientoController;
use App\Http\Controllers\Api\TicketBatchController;
use App\Http\Controllers\Api\TicketConsultaController;
use App\Http\Controllers\Api\TicketRedeemController;
use App\Http\Controllers\Api\TicketScanController;
use App\Http\Controllers\Api\TicketValidateController;
use App\Http\Controllers\Api\TurnoApiController;
use App\Http\Controllers\Api\UbicacionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the Application and given a URI prefix of "/api".
|
*/

Route::post('/control-access-logs', [ControlAccessLogIngestController::class, 'store']);

// Public ubicaciones routes for mobile app
Route::prefix('v1')->group(function () {
    // Public routes - no authentication required
    Route::get('/ubicaciones', [UbicacionController::class, 'index']);
    Route::get('/ubicaciones/principales', [UbicacionController::class, 'principales']);
    Route::get('/ubicaciones/{ubicacion}', [UbicacionController::class, 'show']);
    Route::post('/ubicaciones', [UbicacionController::class, 'store']);
    Route::put('/ubicaciones/{ubicacion}', [UbicacionController::class, 'update']);
    Route::delete('/ubicaciones/{ubicacion}', [UbicacionController::class, 'destroy']);

    // Registro de asistencia por QR de tarjeta
    Route::post('/asistencias/qr', [AsistenciaQrController::class, 'store']);

    // Trabajadores con control de acceso pero sin marcación en app (turno actual)
    Route::get('/asistencias/sin-marca', [AsistenciaSinMarcaController::class, '__invoke'])
        ->middleware('garatepass');

    // Salida de planta (marca hora de salida; mínimo 6 horas entre marcas)
    Route::post('/salida-planta', [SalidaPlantaController::class, 'store']);

    // Movimientos de tarjeta QR (entrada/salida de la línea para baño, café, etc.)
    Route::post('/tarjeta-qr/movimientos', [TarjetaQrMovimientoController::class, 'store']);

    // Activity logs - authenticated routes
    Route::middleware('auth')->group(function () {
        Route::get('/activity-logs', [ActivityLogController::class, 'index']);
        Route::get('/activity-logs/summary', [ActivityLogController::class, 'summary']);
        Route::get('/activity-logs/navigation-history', [ActivityLogController::class, 'navigationHistory']);
        Route::get('/activity-logs/{activityLog}', [ActivityLogController::class, 'show']);
    });

    /*
    |---------------------------------------------------------------------------
    | GaratePass — emisión y validación de vales de almuerzo
    |---------------------------------------------------------------------------
    |
    | Autenticadas con el token compartido de la app (Authorization: Bearer).
    | El token identifica a la aplicación, no a una persona: cada endpoint
    | resuelve la identidad de quien opera a partir del QR escaneado.
    |
    */

    Route::middleware('garatepass')->prefix('tickets')->group(function () {
        Route::post('/scan', TicketScanController::class);
        Route::post('/batch', TicketBatchController::class);
        Route::post('/validate', TicketValidateController::class);
        Route::post('/redeem', TicketRedeemController::class);
        Route::get('/consulta', TicketConsultaController::class);
    });
});

// Filtro Garate — API pública para app Expo y panel web
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::middleware(['api.token', 'throttle:'.config('scan.rate_limit', '60,1')])->group(function () {
        Route::post('/escaneos', [ScanController::class, 'store'])->name('escaneos.store');
        Route::get('/escaneos', [ScanController::class, 'index'])->name('escaneos.index');
        Route::get('/resumen', [ScanController::class, 'resumen'])->name('resumen');
        Route::get('/estado', [ScanController::class, 'estado'])->name('estado');
    });

    Route::get('/filtros', function () {
        return \App\Models\Filter::active()->orderBy('position')->get(['id', 'name']);
    })->name('filtros');
});

// Turnos — validación de dotación (demonio GaratePass)
// Autenticado con el token compartido GaratePass (Authorization: Bearer <token>).
Route::prefix('v1')->middleware('garatepass')->group(function () {
    Route::get('/turnos', [TurnoApiController::class, 'index'])->name('turnos.index');
    Route::post('/turnos/validar-dotacion', [TurnoApiController::class, 'validarDotacion'])->name('turnos.validar-dotacion');
});

// Buk Asistencia - consumo de endpoints externos (token de empresa)
Route::prefix('v1')->name('api.v1.buk.')->middleware('api.token')->group(function () {
    Route::get('/buk/asistencia-empresa', [BukAsistenciaController::class, 'asistenciaEmpresa'])->name('asistencia-empresa');
    Route::get('/buk/obtener-registro-asistencia', [BukAsistenciaController::class, 'obtenerRegistroAsistencia'])->name('obtener-registro-asistencia');
    Route::post('/buk/inyectar-registro-asistencia', [BukAsistenciaController::class, 'inyectarRegistroAsistencia'])->name('inyectar-registro-asistencia');
    Route::get('/buk/obtener-inasistencias', [BukAsistenciaController::class, 'obtenerInasistencias'])->name('obtener-inasistencias');
    Route::post('/buk/clockings', [BukAsistenciaController::class, 'clockings'])->name('clockings');
});
