<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Agrega cabeceras de seguridad a todas las respuestas (hallazgos de OWASP ZAP).
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Si el servidor de Vite está corriendo (npm run dev), se permite su origen.
        $vite = '';
        $viteWs = '';
        if (is_file(public_path('hot'))) {
            $origen = trim((string) file_get_contents(public_path('hot')));
            $vite = ' ' . $origen;
            $viteWs = ' ' . preg_replace('#^http#', 'ws', $origen);
        }

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://cdn.jsdelivr.net" . $vite,
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net" . $vite,
            "font-src 'self' data: https://fonts.gstatic.com https://fonts.bunny.net",
            "img-src 'self' data:",
            "connect-src 'self'" . $vite . $viteWs,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Oculta la versión de PHP (X-Powered-By: PHP/8.2.12).
        $response->headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        return $response;
    }
}