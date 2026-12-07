<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** RN-01: la cuenta debe seguir activa en cada petición protegida. */
class EnsureUsuarioActivo
{
    public function handle(Request $request, Closure $next)
    {
        $usuario = Auth::user();

        if ($usuario && ! $usuario->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return redirect()->route('login')->with('error', 'La cuenta está desactivada.');
            }

            return response()->json(['correcto' => false, 'mensaje' => 'La cuenta está desactivada.', 'errores' => (object) []], 401);
        }

        return $next($request);
    }
}
