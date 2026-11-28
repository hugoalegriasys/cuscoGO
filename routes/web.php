<?php

declare(strict_types=1);

use App\Http\Controllers\AforoVistaController;
use App\Http\Controllers\AutenticacionController;
use App\Http\Controllers\CercaniaController;
use App\Http\Controllers\DisponibilidadController;
use App\Http\Controllers\ResenaController;
use App\Http\Controllers\SitioPatrimonialController;
use App\Http\Controllers\TelemetriaController;
use App\Http\Controllers\TransporteController;
use App\Models\Sitio;
use App\Models\SitioPatrimonial;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * El nombre {sitio} se usa en dos dominios: el catálogo patrimonial (CUS-03)
 * y la telemetría IoT (CUS-06). Un Route::model() global devolvería siempre
 * SitioPatrimonial y rompería la API; por eso el binding examina la URI de
 * la ruta y elige el modelo correcto en cada caso.
 */
Route::bind('sitio', static function (string $valor, RoutingRoute $ruta): Sitio|SitioPatrimonial {
    $uri = $ruta->uri();

    if (str_starts_with($uri, 'api/sitios/') && str_ends_with($uri, '/telemetria')) {
        return Sitio::query()->findOrFail($valor);
    }

    return SitioPatrimonial::query()->findOrFail($valor);
});

Route::get('/', function () {
    return view('welcome');
});

// CUS-01: pantalla pública del aforo. Se añade aparte para no tocar la ruta welcome.
Route::get('/aforo', [AforoVistaController::class, 'index'])->name('aforo.index');

/*
 * CUS-07: las pantallas públicas de autenticación solo están disponibles
 * para visitantes. El middleware `throttle` usa los limiters registrados en
 * AppServiceProvider y devuelve 429 tras cinco intentos por IP/credencial.
 */
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AutenticacionController::class, 'index'])
        ->name('login');
    Route::post('/login', [AutenticacionController::class, 'autenticar'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/register', [AutenticacionController::class, 'registrarVista'])
        ->name('register');
    Route::post('/register', [AutenticacionController::class, 'registrar'])
        ->middleware('throttle:register')
        ->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AutenticacionController::class, 'cerrarSesion'])
        ->name('logout');
});

/*
 * Funcionalidades de turista (CUS-03 disponibilidad, CUS-05 cercanía y
 * CUS-04 transporte). Un admin que intente entrar recibe 403.
 */
Route::middleware(['auth', 'role:turista'])->group(function (): void {
    Route::prefix('sitios')->name('sitios.')->group(function (): void {
        /*
         * Búsqueda por cercanía (CUS-05): el listado se calcula en servidor
         * con Haversine y se muestra ordenado por distancia en la misma vista.
         */
        Route::get('/cercanos', [CercaniaController::class, 'index'])
            ->name('cercanos');
        Route::post('/cercanos', [CercaniaController::class, 'buscarWeb'])
            ->name('cercanos.buscar');

        Route::get('/disponibilidad', [DisponibilidadController::class, 'index'])
            ->name('disponibilidad.index');
        Route::post('/disponibilidad/evaluar', [DisponibilidadController::class, 'evaluar'])
            ->name('disponibilidad.evaluar');
    });

    Route::prefix('transporte')->name('transporte.')->group(function (): void {
        Route::get('/calcular', [TransporteController::class, 'index'])
            ->name('calcular');
        Route::post('/calcular', [TransporteController::class, 'calcularWeb'])
            ->name('calcular.evaluar');
    });
});

/*
 * Funcionalidades administrativas (CUS-03 catálogo y CUS-06 telemetría).
 * La ruta de telemetría se declara antes del resource para que `{sitio}` no
 * capture el segmento literal "telemetria".
 */
Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/sitios/telemetria', [TelemetriaController::class, 'index'])
        ->name('sitios.telemetria.index');

    Route::resource('sitios', SitioPatrimonialController::class);

    Route::post('/sitios/{sitio}/verificar', [SitioPatrimonialController::class, 'verificar'])
        ->name('sitios.verificar');
});

/*
|--------------------------------------------------------------------------
| Reseñas de sitios turísticos (CUS-02: Registrar reseña)
|--------------------------------------------------------------------------
| Ambas rutas usan el grupo 'web' (sesión + CSRF) y CabecerasSeguridad se
| añade globalmente en bootstrap/app.php. whereNumber evita que un id
| manipulado como texto llegue al controlador (CS-01).
|
| throttle:10,1 permite como máximo 10 envíos por minuto, para evitar que
| alguien publique reseñas en masa y altere el promedio de un sitio; el
| envío 11 responde 429. El token CSRF se valida antes del rate limit.
*/
Route::get('/sitios/{sitioId}/resenas', [ResenaController::class, 'index'])
    ->whereNumber('sitioId')
    ->name('resenas.index');

Route::post('/sitios/{sitioId}/resenas', [ResenaController::class, 'store'])
    ->whereNumber('sitioId')
    ->middleware('throttle:10,1')
    ->name('resenas.store');
