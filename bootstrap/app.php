<?php

use App\Http\Middleware\EnsureRol;
use App\Http\Middleware\EnsureUsuarioActivo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Railway termina HTTPS en un proxy: confiar en sus cabeceras X-Forwarded-*.
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'activo' => EnsureUsuarioActivo::class,
            'rol' => EnsureRol::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // Todas las respuestas de error de /api/* usan {correcto:false, mensaje, errores}.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $json = fn (string $mensaje, int $codigo, array $errores = []) => response()->json(
                ['correcto' => false, 'mensaje' => $mensaje, 'errores' => (object) $errores], $codigo);

            return match (true) {
                $e instanceof ValidationException => $json('Datos no válidos', 422, $e->errors()),
                $e instanceof AuthenticationException => $json('Sesión no iniciada o expirada.', 401),
                $e instanceof AuthorizationException => $json('No tiene permiso para esta acción.', 403),
                $e instanceof ModelNotFoundException => $json('Registro no encontrado.', 404),
                $e instanceof TokenMismatchException => $json('La sesión o el token CSRF expiró. Recargue la página e intente de nuevo.', 419),
                $e instanceof QueryException && (string) $e->getCode() === '23000'
                    => $json('La operación entra en conflicto con registros relacionados o duplicados.', 409),
                $e instanceof HttpExceptionInterface => $json(match ($e->getStatusCode()) {
                    403 => $e->getMessage() ?: 'No tiene permiso para esta acción.',
                    404 => 'Recurso no encontrado.',
                    405 => 'Método no permitido.',
                    419 => 'La sesión o el token CSRF expiró. Recargue la página e intente de nuevo.',
                    429 => 'Demasiados intentos. Espere un momento.',
                    default => $e->getMessage() ?: 'Error en la petición.',
                }, $e->getStatusCode()),
                default => $json('Ocurrió un error interno. Intente más tarde.', 500),
            };
        });
    })->create();
