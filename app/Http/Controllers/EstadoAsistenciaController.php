<?php

namespace App\Http\Controllers;

use App\Models\EstadoAsistencia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Catálogo de estados de asistencia: solo lectura (se crea con el seeder). */
class EstadoAsistenciaController extends CatalogoController
{
    protected function modelo(): string
    {
        return EstadoAsistencia::class;
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [];
    }
}
