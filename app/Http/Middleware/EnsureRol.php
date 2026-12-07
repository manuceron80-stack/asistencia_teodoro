<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** RN-02: autorización por rol en el servidor. Uso: middleware('rol:administrador'). */
class EnsureRol
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        if (! $request->user() || ! in_array($request->user()->rol, $roles, true)) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                abort(403, 'No tiene permiso para esta acción.');
            }

            return response()->json(['correcto' => false, 'mensaje' => 'No tiene permiso para esta acción.', 'errores' => (object) []], 403);
        }

        return $next($request);
    }
}
