<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;

/** Formato único de respuestas JSON: {correcto, mensaje, datos|errores}. */
trait RespondeJson
{
    protected function ok(mixed $datos = null, string $mensaje = 'Operación correcta', int $codigo = 200): JsonResponse
    {
        return response()->json(['correcto' => true, 'mensaje' => $mensaje, 'datos' => $datos ?? (object) []], $codigo);
    }

    protected function creado(mixed $datos = null, string $mensaje = 'Registro guardado'): JsonResponse
    {
        return $this->ok($datos, $mensaje, 201);
    }

    protected function error(string $mensaje, int $codigo = 422, array $errores = []): JsonResponse
    {
        return response()->json(['correcto' => false, 'mensaje' => $mensaje, 'errores' => (object) $errores], $codigo);
    }
}
