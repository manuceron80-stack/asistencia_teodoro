<?php

use App\Http\Controllers\AlumnoController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\AulaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CicloController;
use App\Http\Controllers\DiaNoLaborableController;
use App\Http\Controllers\EstadoAsistenciaController;
use App\Http\Controllers\GradoController;
use App\Http\Controllers\GrupoController;
use App\Http\Controllers\InscripcionController;
use App\Http\Controllers\JustificacionController;
use App\Http\Controllers\MaestroController;
use App\Http\Controllers\MotivoJustificacionController;
use App\Http\Controllers\ReportesController;
use App\Http\Controllers\TurnoController;
use App\Http\Controllers\TutorController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\Web;
use Illuminate\Support\Facades\Route;

/*
| API JSON dentro del grupo "web": usa sesión por cookie y protección CSRF (cookie XSRF-TOKEN
| que Angular reenvía en el encabezado X-XSRF-TOKEN). No se usan tokens stateless.
*/
Route::prefix('api')->group(function () {
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware(['auth', 'activo'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('usuario-actual', [AuthController::class, 'usuarioActual']);

        // Lectura para administrador y maestro (los controladores filtran por rol/grupo).
        Route::get('grados', [GradoController::class, 'index']);
        Route::get('estados', [EstadoAsistenciaController::class, 'index']);
        Route::get('motivos-justificacion', [MotivoJustificacionController::class, 'index']);
        Route::get('turnos', [TurnoController::class, 'index']);
        Route::get('aulas', [AulaController::class, 'index']);
        Route::get('ciclos', [CicloController::class, 'index']);
        Route::get('dias-no-laborables', [DiaNoLaborableController::class, 'index']);
        Route::get('grupos', [GrupoController::class, 'index']);
        Route::get('grupos/{id}', [GrupoController::class, 'show'])->whereNumber('id');
        Route::get('grupos/{id}/alumnos', [GrupoController::class, 'alumnos'])->whereNumber('id');
        Route::get('alumnos', [AlumnoController::class, 'index']);
        Route::get('alumnos/{id}', [AlumnoController::class, 'show'])->whereNumber('id');
        Route::get('tutores', [TutorController::class, 'index']);
        Route::get('tutores/{id}', [TutorController::class, 'show'])->whereNumber('id');
        Route::get('inscripciones', [InscripcionController::class, 'index']);

        Route::get('asistencias', [AsistenciaController::class, 'index']);
        Route::get('asistencias/pase', [AsistenciaController::class, 'pase']);
        Route::post('asistencias/lote', [AsistenciaController::class, 'guardarLote']);

        Route::get('justificaciones', [JustificacionController::class, 'index']);
        Route::get('justificaciones/{id}', [JustificacionController::class, 'show'])->whereNumber('id');
        Route::get('justificaciones/{id}/documento', [JustificacionController::class, 'documento'])->whereNumber('id');
        Route::post('justificaciones', [JustificacionController::class, 'store']);
        // POST también edita: PHP no procesa multipart con PUT (se acepta _method=PUT).
        Route::match(['put', 'patch', 'post'], 'justificaciones/{id}', [JustificacionController::class, 'update'])->whereNumber('id');

        Route::get('reportes', [ReportesController::class, 'index']);
        Route::get('reportes/exportar', [ReportesController::class, 'exportar']);
        Route::get('dashboard', [ReportesController::class, 'dashboard']);

        // Solo administrador.
        Route::middleware('rol:administrador')->group(function () {
            Route::get('usuarios', [UsuarioController::class, 'index']);
            Route::post('usuarios', [UsuarioController::class, 'store']);
            Route::get('usuarios/{id}', [UsuarioController::class, 'show'])->whereNumber('id');
            Route::match(['put', 'patch'], 'usuarios/{id}', [UsuarioController::class, 'update'])->whereNumber('id');
            Route::put('usuarios/{id}/contrasena', [UsuarioController::class, 'restablecerContrasena'])->whereNumber('id');

            Route::get('maestros', [MaestroController::class, 'index']);
            Route::post('maestros', [MaestroController::class, 'store']);
            Route::get('maestros/{id}', [MaestroController::class, 'show'])->whereNumber('id');
            Route::match(['put', 'patch'], 'maestros/{id}', [MaestroController::class, 'update'])->whereNumber('id');
            Route::delete('maestros/{id}', [MaestroController::class, 'destroy'])->whereNumber('id');

            foreach ([
                'ciclos' => CicloController::class,
                'grados' => GradoController::class,
                'turnos' => TurnoController::class,
                'aulas' => AulaController::class,
                'motivos-justificacion' => MotivoJustificacionController::class,
                'dias-no-laborables' => DiaNoLaborableController::class,
                'grupos' => GrupoController::class,
                'tutores' => TutorController::class,
            ] as $ruta => $controlador) {
                Route::post($ruta, [$controlador, 'store']);
                Route::match(['put', 'patch'], "$ruta/{id}", [$controlador, 'update'])->whereNumber('id');
                Route::delete("$ruta/{id}", [$controlador, 'destroy'])->whereNumber('id');
            }

            Route::post('alumnos', [AlumnoController::class, 'store']);
            Route::match(['put', 'patch'], 'alumnos/{id}', [AlumnoController::class, 'update'])->whereNumber('id');

            Route::post('inscripciones', [InscripcionController::class, 'store']);
            Route::match(['put', 'patch'], 'inscripciones/{id}', [InscripcionController::class, 'update'])->whereNumber('id');
            Route::delete('inscripciones/{id}', [InscripcionController::class, 'destroy'])->whereNumber('id');
        });
    });

    // Cualquier otra ruta /api/* devuelve JSON 404, nunca el HTML de la SPA.
    Route::any('{cualquiera}', fn () => abort(404))->where('cualquiera', '.*');
});

/*
| Interfaz web (Blade + Bootstrap 5). Formularios con @csrf, sesión por cookie y los mismos
| middleware de seguridad que la API: auth (sesión), activo (cuenta vigente) y rol (administrador).
*/
Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('login', [Web\AuthController::class, 'formulario'])->name('login');
    Route::post('login', [Web\AuthController::class, 'login'])->name('login.entrar');
});

Route::middleware(['auth', 'activo'])->group(function () {
    Route::post('logout', [Web\AuthController::class, 'logout'])->name('logout');
    Route::get('dashboard', [Web\AuthController::class, 'dashboard'])->name('dashboard');

    // Lectura para administrador y maestro (los controladores de negocio filtran por rol y grupo).
    Route::get('grupos', [Web\GrupoController::class, 'index'])->name('grupos.index');
    Route::get('grupos/{id}', [Web\GrupoController::class, 'show'])->whereNumber('id')->name('grupos.show');
    Route::get('alumnos', [Web\AlumnoController::class, 'index'])->name('alumnos.index');
    Route::get('tutores', [Web\TutorController::class, 'index'])->name('tutores.index');

    Route::get('asistencias/pase', [Web\AsistenciaController::class, 'pase'])->name('asistencias.pase');
    Route::post('asistencias/lote', [Web\AsistenciaController::class, 'guardarLote'])->name('asistencias.lote');
    Route::get('historial', [Web\AsistenciaController::class, 'historial'])->name('historial.index');

    Route::get('justificaciones/{id}/documento', [Web\JustificacionController::class, 'documento'])->whereNumber('id')->name('justificaciones.documento');
    Route::resource('justificaciones', Web\JustificacionController::class)->except('show')
        ->parameters(['justificaciones' => 'id'])->whereNumber('id');

    Route::get('reportes', [Web\ReporteController::class, 'index'])->name('reportes.index');
    Route::get('reportes/exportar', [Web\ReporteController::class, 'exportar'])->name('reportes.exportar');

    // Solo administrador.
    Route::middleware('rol:administrador')->group(function () {
        Route::put('usuarios/{id}/contrasena', [Web\UsuarioController::class, 'restablecer'])->whereNumber('id')->name('usuarios.contrasena');

        foreach ([
            'usuarios' => [Web\UsuarioController::class, ['show', 'destroy']],
            'maestros' => [Web\MaestroController::class, ['show']],
            'ciclos' => [Web\CicloController::class, ['show']],
            'grados' => [Web\GradoController::class, ['show']],
            'turnos' => [Web\TurnoController::class, ['show']],
            'aulas' => [Web\AulaController::class, ['show']],
            'motivos' => [Web\MotivoController::class, ['show']],
            'dias-no-laborables' => [Web\DiaNoLaborableController::class, ['show']],
            'grupos' => [Web\GrupoController::class, ['index', 'show']],
            'tutores' => [Web\TutorController::class, ['index', 'show']],
            'alumnos' => [Web\AlumnoController::class, ['index', 'show', 'destroy']],
            'inscripciones' => [Web\InscripcionController::class, ['show']],
        ] as $ruta => [$controlador, $excepto]) {
            Route::resource($ruta, $controlador)->except($excepto)->parameters([$ruta => 'id'])->whereNumber('id');
        }
    });
});

// La SPA Angular quedó fuera de uso (ver README, sección "Frontend Angular retirado").
