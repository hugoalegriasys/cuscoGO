<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hardening HTTP global de CUS-02 (Registrar reseña).
 *
 * Se registra en bootstrap/app.php mediante $middleware->append(...), por lo que
 * se aplica a TODAS las respuestas: la página de reseñas, el POST de registro,
 * las respuestas 419/422/429 y también la ruta de salud /up.
 *
 * Cierra los hallazgos del informe OWASP ZAP 2.17.0 del 17/11/2026:
 *  - 10038 (medio): CSP no configurada.
 *  - 10020 (medio): falta de cabecera anti-clickjacking.
 *  - 10021 (bajo): falta de X-Content-Type-Options.
 *  - 10037 (bajo) y 20020 (alto): divulgación de la versión de PHP.
 * Referrer-Policy no aparece en ese informe, pero complementa la defensa
 * contra la fuga de la URL del sitio al abrir enlaces externos.
 */
class CabecerasSeguridad
{
    /**
     * Deja pasar la petición y endurece la respuesta antes de devolverla.
     *
     * Se aplica después del controlador para poder sobrescribir cualquier
     * cabecera que el framework, Vite o el servidor web hayan generado.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        /*
         * Si el servidor de Vite está corriendo (npm run dev), se permite su
         * origen HTTP y su equivalente WebSocket en connect-src; en producción
         * el fichero public/hot no existe y no se abre ningún origen extra.
         */
        $vite = '';
        $viteWs = '';
        if (is_file(public_path('hot'))) {
            $origen = trim((string) file_get_contents(public_path('hot')));
            $vite = ' '.$origen;
            $viteWs = ' '.preg_replace('#^http#', 'ws', $origen);
        }

        /*
         * Content-Security-Policy (ZAP 10038): lista blanca de orígenes que el
         * navegador puede cargar. Limita el impacto de un XSS almacenado en el
         * comentario de una reseña (CS-02), porque bloquea scripts inline y
         * conexiones a dominios no autorizados aunque el escape falle.
         *  - default-src 'self': todo lo no declarado solo desde este sitio.
         *  - object-src 'none' y base-uri 'self': sin plugins ni base externa.
         *  - form-action 'self': el formulario de reseñas no puede enviarse a
         *    un dominio controlado por el atacante.
         *  - frame-ancestors 'none': nadie puede incrustar la página (CS-01).
         * 'unsafe-inline'/'unsafe-eval' se mantienen de forma temporal porque
         * Tailwind CDN y Vite inyectan estilos/código en desarrollo; es un
         * riesgo residual documentado en docs/historias/CUS-02-registrar-resena.md
         * (sección 4).
         */
        $csp = implode('; ', [
            "default-src 'self'",
            /*
             * El mapa del flujo unificado carga Leaflet desde unpkg y sus
             * teselas desde proveedores HTTPS (CartoDB/Esri), permitidos por
             * img-src. connect-src incluye además el servidor público OSRM:
             * sin ese origen exacto el navegador bloquearía el fetch que
             * dibuja la ruta del usuario al sitio seleccionado.
             */
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://unpkg.com".$vite,
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net https://unpkg.com".$vite,
            "font-src 'self' data: https://fonts.gstatic.com https://fonts.bunny.net",
            "img-src 'self' data: https:",
            "connect-src 'self' https://router.project-osrm.org".$vite.$viteWs,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        // CSP: defensa en profundidad contra XSS e inyección de contenido.
        $response->headers->set('Content-Security-Policy', $csp);

        /*
         * X-Frame-Options: DENY (ZAP 10020): prohíbe mostrar la página dentro
         * de un <iframe>, evitando clickjacking sobre el formulario de reseñas.
         * Se envía junto con frame-ancestors 'none' por compatibilidad con
         * navegadores antiguos que aún no interpretan la directiva CSP.
         */
        $response->headers->set('X-Frame-Options', 'DENY');

        /*
         * X-Content-Type-Options: nosniff (ZAP 10021): impide que el navegador
         * "adivine" un MIME type distinto del declarado; sin esto, una respuesta
         * de texto podría interpretarse como HTML/JavaScript y ejecutarse.
         */
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        /*
         * Referrer-Policy: en saltos entre sitios se comparte solo el origen,
         * no la ruta completa (/sitios/{id}/resenas) ni los parámetros de la
         * consulta; así no se filtra el sitio que está reseñando el usuario.
         */
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        /*
         * X-Powered-By (ZAP 10037, bajo; ZAP 20020, alto): PHP/8.2.12 revelaba
         * la versión del intérprete y permitía buscar CVEs conocidos (ver
         * composer-audit-antes.txt). Se elimina en la Response de Laravel y con
         * header_remove() porque PHP puede volver a añadirla por debajo
         * (expose_php=On en php.ini). Ninguna de las dos líneas cambia la
         * funcionalidad: solo reduce la superficie de información expuesta.
         */
        $response->headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        return $response;
    }
}
