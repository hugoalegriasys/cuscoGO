<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

final class RoleMiddleware
{
    /**
     * @param  Closure(Request): mixed  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): mixed
    {
        if ($roles === []) {
            return $next($request);
        }

        $usuario = $request->user();

        if (! $usuario instanceof User) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'exitoso' => false,
                    'mensaje' => 'No autorizado.',
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        if (! in_array($usuario->role, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'exitoso' => false,
                    'mensaje' => 'Acceso denegado.',
                ], 403);
            }

            abort(403, 'Acceso denegado.');
        }

        return $next($request);
    }
}
