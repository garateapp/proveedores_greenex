<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AsistenciaQrController;
use App\Http\Controllers\Api\AsistenciaSinMarcaController;
use App\Http\Controllers\Api\ControlAccessLogIngestController;
use App\Http\Controllers\Api\TarjetaQrMovimientoController;
use App\Http\Controllers\Api\TicketBatchController;
use App\Http\Controllers\Api\TicketConsultaController;
use App\Http\Controllers\Api\TicketRedeemController;
use App\Http\Controllers\Api\TicketScanController;
use App\Http\Controllers\Api\TicketValidateController;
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
