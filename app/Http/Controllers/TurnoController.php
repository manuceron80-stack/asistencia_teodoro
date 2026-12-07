<?php

namespace App\Http\Controllers;

use App\Support\Formato;

use App\Models\Turno;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** RF-18 (turnos). La hora de salida debe ser posterior a la de entrada (RN-22). */
class TurnoController extends CatalogoController
{
    protected function modelo(): string
    {
        return Turno::class;
    }

    protected function columnasBusqueda(): array
    {
        return ['nombre'];
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [
            'nombre' => ['required', 'string', 'max:45', Formato::ALFANUMERICO, Rule::unique('turnos', 'nombre')->ignore($registro?->idTurnos, 'idTurnos')],
            'hora_entrada' => ['required', 'date_format:H:i'],
            'hora_salida' => ['required', 'date_format:H:i', 'after:hora_entrada'],
        ];
    }

    protected function validarNegocio(array $datos, ?Model $registro): ?JsonResponse
    {
        return null;
    }
}
