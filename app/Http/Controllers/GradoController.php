<?php

namespace App\Http\Controllers;

use App\Support\Formato;

use App\Models\Grado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** RF-05. Catálogo de grados 1 a 6. */
class GradoController extends CatalogoController
{
    protected function modelo(): string
    {
        return Grado::class;
    }

    protected function columnasBusqueda(): array
    {
        return ['descripcion'];
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [
            'Numero' => ['required', 'integer', 'between:1,6', Rule::unique('grados', 'Numero')->ignore($registro?->idGrados, 'idGrados')],
            'descripcion' => ['nullable', 'string', 'max:45', Formato::SIN_HTML],
        ];
    }

    protected function ordenar(\Illuminate\Database\Eloquent\Builder $consulta): \Illuminate\Database\Eloquent\Builder
    {
        return $consulta->orderBy('Numero');
    }
}
