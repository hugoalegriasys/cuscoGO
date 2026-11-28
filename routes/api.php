<?php

declare(strict_types=1);

use App\Http\Controllers\Api\SitioAforoController;
use App\Http\Controllers\AutenticacionApiController;
use App\Http\Controllers\CercaniaController;
use App\Http\Controllers\DisponibilidadController;
use App\Http\Controllers\TelemetriaController;
use App\Http\Controllers\TransporteController;
use Illuminate\Support\Facades\Route;

/*
 * CUS-07: registro y login son públicos, pero mantienen el mismo limite de
 * intentos que la interfaz web para evitar fuerza bruta y enumeración.
 */
Route::post('/register', [AutenticacionApiController::class, 'registrar'])
    ->middleware('throttle:register')
    ->name('api.register');

Route::post('/login', [AutenticacionApiController::class, 'login'])
    ->middleware('throttle:login')
    ->name('api.login');

Route::middleware(['auth:sanctum', 'role:turista'])->group(function (): void {
    Route::post('/disponibilidad/evaluar', [DisponibilidadController::class, 'evaluar'])
        ->name('api.disponibilidad.evaluar');

    Route::post('/transporte/calcular', [TransporteController::class, 'calcularApi'])
        ->name('api.transporte.calcular');

    // GET y POST comparten contrato y nombre para /api/sitios/cercanos (CUS-05).
    Route::match(['get', 'post'], '/sitios/cercanos', [CercaniaController::class, 'buscarApi'])
        ->name('api.sitios.cercanos');
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AutenticacionApiController::class, 'me'])
        ->name('api.me');
    Route::post('/logout', [AutenticacionApiController::class, 'logout'])
        ->name('api.logout');
});

/*
 * CUS-06: telemetría de un sitio del catálogo de turismo. El parámetro
 * {sitio} se resuelve con App\Models\Sitio gracias al binding condicional
 * definido en routes/web.php (allí el mismo nombre apunta a SitioPatrimonial).
 */
Route::middleware(['auth:sanctum', 'role:admin'])->group(function (): void {
    Route::get('/sitios/{sitio}/telemetria', [TelemetriaController::class, 'showApi'])
        ->whereNumber('sitio')
        ->name('api.sitios.telemetria');
});

/*
 * CUS-01: {sitioId} es un slug (machu-picchu), por eso no se aplica
 * whereNumber() como en la telemetría de CUS-06.
 */
Route::get('/sitios/{sitioId}/aforo', [SitioAforoController::class, 'show'])
    ->name('api.sitios.aforo');
