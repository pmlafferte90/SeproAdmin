<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\Auth\AuthController;
use App\Http\Controllers\Empresa\ClienteController;
use App\Http\Controllers\Mantenimiento\AreaController;
use App\Http\Controllers\Mantenimiento\ExtintorController;
use App\Http\Controllers\Mantenimiento\NomenclaturaController;

/*
|--------------------------------------------------------------------------
| Rutas de la app móvil (sepro-mobile)
|--------------------------------------------------------------------------
| Autenticación por token (sanctum), sin sesión web ni CSRF.
| Montadas con el middleware "api" bajo el prefijo /api.
*/

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
});

Route::middleware(['auth:sanctum', 'throttle:sync'])
    ->withoutMiddleware('throttle:api')
    ->group(function () {
        // Catálogos (descarga incremental con updated_after)
        Route::get('/cliente', [ClienteController::class, 'indexApi']);
        Route::get('/localidades', [ClienteController::class, 'indexApiLocalidades']);
        Route::get('/areas', [AreaController::class, 'indexApiAreas']);
        Route::get('/ubicaciones', [AreaController::class, 'indexApiUbicaciones']);
        Route::get('/areas-empresa', [AreaController::class, 'indexApiAreasEmpresa']);
        Route::get('/nomenclaturas', [NomenclaturaController::class, 'indexApiNomenclaturas']);
        Route::get('/tipos-nomenclatura', [NomenclaturaController::class, 'indexApiTipos']);

        // Controles de extintor (descarga incremental + sincronización offline)
        Route::get('/controles', [ExtintorController::class, 'indexApiControles']);
        Route::post('/controles/sync', [ExtintorController::class, 'syncControlesMovil']);
        Route::post('/controles/{id}/imagen', [ExtintorController::class, 'subirImagenControlMovil']);
    });
