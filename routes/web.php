<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\SitioAdminController;
use App\Http\Controllers\AforoVistaController;
use App\Http\Controllers\AutenticacionController;
use App\Http\Controllers\CercaniaController;
use App\Http\Controllers\DisponibilidadController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ResenaController;
use App\Http\Controllers\SitioDetalleController;
use App\Http\Controllers\SitioPatrimonialController;
use App\Http\Controllers\Sitios\ResenaSitioController;
use App\Http\Controllers\SitioShowController;
use App\Http\Controllers\TelemetriaController;
use App\Http\Controllers\TransporteController;
use App\Models\Sitio;
use App\Models\SitioPatrimonial;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/*
 * Binding compartido del parámetro {sitio}. Tres dominios conviven sin
 * colisiones: catálogo patrimonial (CUS-03), telemetría IoT (CUS-06) y la
 * nueva ficha pública por slug. El bindingField de la ruta es la fuente de
 * verdad; la URI se conserva como compatibilidad con las rutas históricas.
 */
Route::bind('sitio', static function (string $valor, RoutingRoute $ruta): Sitio|SitioPatrimonial {
    $uri = $ruta->uri();

    if ($ruta->bindingFieldFor('sitio') === 'slug') {
        return Sitio::query()->where('slug', $valor)->firstOrFail();
    }

    if (str_starts_with($uri, 'api/sitios/') && str_ends_with($uri, '/telemetria')) {
        return Sitio::query()->findOrFail($valor);
    }

    /*
     * GET /sitios/{sitio} atiende ids y slugs con el mismo controlador: los
     * valores no numéricos se resuelven como Sitio para la ficha pública.
     */
    if (! ctype_digit($valor) && str_starts_with($uri, 'sitios/')) {
        return Sitio::query()->where('slug', $valor)->firstOrFail();
    }

    return SitioPatrimonial::query()->findOrFail($valor);
});

/*
 * Patrón del slug público: excluye ids numéricos (para no capturar el
 * resource de administración) y la palabra reservada "create", que el
 * resource registra después de esta ruta.
 */
$patronSlug = '^(?!\d+$|create$|telemetria$)[a-z0-9-]+$';

Route::get('/', [HomeController::class, 'index'])->name('inicio');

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
 * Telemetría CUS-06: se declara antes que la ficha por slug para que el
 * segmento literal "telemetria" nunca sea interpretado como un sitio público.
 * El middleware se aplica a la ruta para conservar su protección original.
 */
Route::get('/sitios/telemetria', [TelemetriaController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('sitios.telemetria.index');

/*
 * Flujo unificado: alias nominal de la ficha integral. Laravel agrupa las
 * rutas por método + URI; declarar este nombre en HEAD permite que
 * route('sitios.detalle', $slug) genere /sitios/{slug} sin sobrescribir el GET
 * histórico `sitios.show`. El GET real se resuelve con SitioShowController.
 */
Route::match(['head'], '/sitios/{sitio:slug}', [SitioDetalleController::class, 'show'])
    ->where('sitio', $patronSlug)
    ->name('sitios.detalle');

Route::get('/sitios/{sitio}', [SitioShowController::class, '__invoke'])
    ->where('sitio', '^(?!create$|telemetria$)[a-z0-9-]+$')
    ->name('sitios.show');

/*
 * Funcionalidades administrativas históricas (CUS-03 catálogo y verificación).
 * El show se omite aquí porque lo atiende SitioShowController (compatibilidad
 * con ids y con la nueva ficha por slug). El resto del resource sigue igual.
 */
Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/sitios', [SitioPatrimonialController::class, 'index'])->name('sitios.index');
    Route::get('/sitios/create', [SitioPatrimonialController::class, 'create'])->name('sitios.create');
    Route::post('/sitios', [SitioPatrimonialController::class, 'store'])->name('sitios.store');
    Route::get('/sitios/{sitio}/edit', [SitioPatrimonialController::class, 'edit'])->name('sitios.edit');
    Route::put('/sitios/{sitio}', [SitioPatrimonialController::class, 'update'])->name('sitios.update');
    Route::patch('/sitios/{sitio}', [SitioPatrimonialController::class, 'update']);
    Route::delete('/sitios/{sitio}', [SitioPatrimonialController::class, 'destroy'])->name('sitios.destroy');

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

/*
 * Flujo unificado: la ficha exige sesión para opinar. El slug identifica al
 * sitio y el autor se obtiene de auth(); la ruta numérica de CUS-02 sigue
 * intacta porque la usa el flujo público histórico y su batería de pruebas.
 */
Route::post('/sitios/{sitio:slug}/resenas', [ResenaSitioController::class, 'store'])
    ->where('sitio', $patronSlug)
    ->middleware(['auth', 'throttle:10,1'])
    ->name('sitios.resenas.store');

/*
 * Panel del flujo unificado. Prefijo /admin para no mezclarse con el resource
 * /sitios de CUS-03; el middleware 'admin' exige sesión y role=admin.
 */
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/sitios', [SitioAdminController::class, 'index'])
        ->name('sitios.index');
    Route::get('/sitios/crear', [SitioAdminController::class, 'create'])
        ->name('sitios.create');
    Route::post('/sitios', [SitioAdminController::class, 'store'])
        ->name('sitios.store');
    Route::get('/sitios/{sitioAdmin}/editar', [SitioAdminController::class, 'edit'])
        ->name('sitios.edit');
    Route::put('/sitios/{sitioAdmin}', [SitioAdminController::class, 'update'])
        ->name('sitios.update');
    Route::post('/sitios/{sitioAdmin}/estado', [SitioAdminController::class, 'estado'])
        ->name('sitios.estado');
});
