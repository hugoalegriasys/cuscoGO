<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Control de acceso del panel administrativo del flujo unificado.
 *
 * Comprueba simultáneamente sesión activa y rol admin. devolver 403 (y no una
 * redirección) evita filtrar la existencia del panel a usuarios sin permiso;
 * el middleware 'auth' de la ruta ya se encarga de enviar a /login a los
 * invitados, por lo que aquí solo puede llegar un usuario autenticado.
 */
final class EnsureUserIsAdmin
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = auth()->user();

        if (! auth()->check() || ! $usuario instanceof User || $usuario->role !== User::ROL_ADMIN) {
            abort(Response::HTTP_FORBIDDEN, 'Acceso denegado.');
        }

        return $next($request);
    }
}
