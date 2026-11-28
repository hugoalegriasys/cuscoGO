<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\AutenticacionServiceInterface;
use App\Contracts\CercaniaServiceInterface;
use App\Contracts\DisponibilidadServiceInterface;
use App\Contracts\ResenaRepository;
use App\Contracts\SiteSensorClientInterface;
use App\Contracts\SiteSensorInterface;
use App\Contracts\TelemetriaAforoServiceInterface;
use App\Contracts\TransporteServiceInterface;
use App\Contracts\UsuarioRepositoryInterface;
use App\Repositories\EloquentResenaRepository;
use App\Repositories\UsuarioRepository;
use App\Services\AutenticacionService;
use App\Services\CercaniaService;
use App\Services\DisponibilidadService;
use App\Services\HttpSiteSensor;
use App\Services\HttpSiteSensorClient;
use App\Services\SimulatedSiteSensor;
use App\Services\TelemetriaAforoService;
use App\Services\TransporteService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Vincula la interfaz con su implementación concreta en el Service Container
        $this->app->bind(DisponibilidadServiceInterface::class, DisponibilidadService::class);
        $this->app->bind(TransporteServiceInterface::class, TransporteService::class);
        $this->app->bind(CercaniaServiceInterface::class, CercaniaService::class);

        /*
         * CUS-06: el cliente HTTP es el único que conoce la URL del sensor;
         * el servicio de resiliencia solo depende del contrato, por lo que
         * las pruebas pueden sustituirlo por Http::fake() sin cambiar código.
         */
        $this->app->bind(SiteSensorClientInterface::class, HttpSiteSensorClient::class);
        $this->app->bind(TelemetriaAforoServiceInterface::class, TelemetriaAforoService::class);

        /*
         * CUS-01: AforoService solo conoce SiteSensorInterface. En local y en
         * Cypress usamos el sensor simulado; con SENSOR_DRIVER=http se habilita
         * el adaptador real. Usamos config() (no env()) para poder cambiarlo
         * desde las pruebas con config()->set().
         */
        $this->app->bind(SiteSensorInterface::class, static function (): SiteSensorInterface {
            if (config('services.aforo_sensor.driver') === 'http') {
                return new HttpSiteSensor;
            }

            return new SimulatedSiteSensor;
        });

        /*
         * CUS-02: el servicio de reseñas depende solo del contrato. Aquí se
         * decide la implementación concreta (Eloquent); en Unit tests se
         * sustituye por un mock, sin cambiar ResenaService ni el controlador.
         */
        $this->app->bind(ResenaRepository::class, EloquentResenaRepository::class);

        // CUS-07: autenticación web/API con el mismo servicio de dominio.
        $this->app->bind(
            StatefulGuard::class,
            static fn ($app): StatefulGuard => $app['auth']->guard('web'),
        );
        $this->app->bind(UsuarioRepositoryInterface::class, UsuarioRepository::class);
        $this->app->bind(AutenticacionServiceInterface::class, AutenticacionService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', static fn (Request $request): Limit => Limit::perMinute(5)->by(
            $request->ip().'|'.mb_strtolower((string) $request->input('email')),
        ));

        RateLimiter::for('register', static fn (Request $request): Limit => Limit::perMinute(5)->by(
            $request->ip(),
        ));
    }
}
