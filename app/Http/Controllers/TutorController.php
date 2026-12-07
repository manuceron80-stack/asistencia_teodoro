<?php

namespace App\Http\Controllers;

use App\Support\Formato;

use App\Models\Tutor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** RF-15. Tutores. El maestro solo ve los tutores de los alumnos inscritos en sus grupos. */
class TutorController extends CatalogoController
{
    protected function modelo(): string
    {
        return Tutor::class;
    }

    protected function columnasBusqueda(): array
    {
        return ['nombre', 'ap_paterno', 'ap_materno', 'telefono'];
    }

    protected function consultaBase(Request $request): Builder
    {
        $consulta = Tutor::query()->withCount('alumnos');

        if (! $this->esAdmin()) {
            $grupos = $this->gruposPermitidos()->select('idGrupos');
            $consulta->whereHas('alumnos.inscripciones', fn ($q) => $q->whereIn('idGrupos', $grupos));
        }

        return $consulta;
    }

    protected function ordenar(\Illuminate\Database\Eloquent\Builder $consulta): \Illuminate\Database\Eloquent\Builder
    {
        return $consulta->orderBy('ap_paterno')->orderBy('nombre');
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [
            'nombre' => ['required', 'string', 'max:50', Formato::NOMBRE],
            'ap_paterno' => ['required', 'string', 'max:50', Formato::NOMBRE],
            'ap_materno' => ['nullable', 'string', 'max:50', Formato::NOMBRE],
            'telefono' => ['required', 'string', 'max:15', Formato::TELEFONO],
        ];
    }
}
