<?php

declare(strict_types=1);

use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /*
         * CUS-02: las cabeceras de seguridad se aplican a TODAS las respuestas,
         * incluidas las de error (419/422/429) y /up, para cerrar los hallazgos
         * 10038, 10020, 10021 y 10037 del informe OWASP ZAP 2.17.0.
         */
        $middleware->append(CabecerasSeguridad::class);
        $middleware->append(SecurityHeaders::class);
        /*
         * Flujo unificado: 'admin' protege /admin/sitios con una regla simple
         * (sesión + role=admin). El alias 'role' se conserva para las rutas
         * históricas de CUS-03/CUS-05/CUS-06 y sus pruebas.
         */
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(static function (AuthenticationException $exception, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'exitoso' => false,
                    'mensaje' => 'No autorizado.',
                ], 401);
            }
        });

        $exceptions->render(static function (AuthorizationException $exception, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'exitoso' => false,
                    'mensaje' => 'Acceso denegado.',
                ], 403);
            }
        });
    })->create();
