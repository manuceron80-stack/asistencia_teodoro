<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_INTENTOS = 5;

    /** RF-01. Inicia sesión con Usuario y contraseña (cookie de sesión + CSRF). */
    public function login(Request $request)
    {
        $datos = $request->validate([
            'Usuario' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $llave = Str::lower($datos['Usuario']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($llave, self::MAX_INTENTOS)) {
            $seg = RateLimiter::availableIn($llave);

            return $this->error("Demasiados intentos. Intente de nuevo en {$seg} segundos.", 429);
        }

        // Solo cuentas activas pueden ingresar (RN-01).
        $ok = Auth::attempt(['Usuario' => $datos['Usuario'], 'password' => $datos['password'], 'activo' => 1]);

        if (! $ok) {
            RateLimiter::hit($llave, 60);

            return $this->error('Usuario o contraseña incorrectos, o cuenta inactiva.', 401);
        }

        RateLimiter::clear($llave);
        $request->session()->regenerate();

        return $this->ok($this->datosUsuario(), 'Sesión iniciada');
    }

    /** RF-14. Cierra sesión: invalida la sesión y regenera el token CSRF. */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->ok(null, 'Sesión cerrada');
    }

    public function usuarioActual()
    {
        return $this->ok($this->datosUsuario());
    }

    private function datosUsuario(): array
    {
        $u = Auth::user();
        $maestro = $u->rol === 'maestro' ? $u->maestro : null;

        return [
            'idUsuarios' => $u->idUsuarios,
            'Usuario' => $u->Usuario,
            'rol' => $u->rol,
            'nombre' => $maestro ? trim("{$maestro->Nombre} {$maestro->ap_paterno}") : $u->Usuario,
            'idMaestros' => $maestro?->idMaestros,
        ];
    }
}
