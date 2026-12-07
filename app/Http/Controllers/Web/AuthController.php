<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\AuthController as AuthNegocio;
use App\Http\Controllers\ReportesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** RF-01 y RF-14. Inicio y cierre de sesión con formularios Blade (CSRF, regeneración de sesión y límite de intentos). */
class AuthController extends WebController
{
    public function formulario()
    {
        return view('auth.login');
    }

    public function login()
    {
        $r = $this->llamar(AuthNegocio::class, 'login', mismaPeticion: true);

        if ($r->getStatusCode() >= 400) {
            return back()->withInput(request()->only('Usuario'))->with('error', $r->getData()->mensaje);
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Sesión cerrada.');
    }

    /** RF-19. Panel de inicio con totales del día y del mes según el rol. */
    public function dashboard()
    {
        $d = $this->datos($this->llamar(ReportesController::class, 'dashboard'));

        return view('dashboard', ['d' => $d]);
    }
}
