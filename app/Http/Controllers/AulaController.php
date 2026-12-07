<?php

namespace App\Http\Controllers;

use App\Support\Formato;

use App\Models\Aula;
use App\Models\Inscripcion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** RF-18 (aulas). La capacidad no puede quedar por debajo de los alumnos ya inscritos. */
class AulaController extends CatalogoController
{
    protected function modelo(): string
    {
        return Aula::class;
    }

    protected function columnasBusqueda(): array
    {
        return ['nombre', 'descripcion'];
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [
            'nombre' => ['required', 'string', 'max:45', Formato::ALFANUMERICO, Rule::unique('aulas', 'nombre')->ignore($registro?->idAulas, 'idAulas')],
            'capacidad' => ['required', 'integer', 'min:1', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:150', Formato::SIN_HTML],
        ];
    }

    protected function validarNegocio(array $datos, ?Model $registro): ?JsonResponse
    {
        if ($registro) {
            $maximo = Inscripcion::query()
                ->join('grupos', 'grupos.idGrupos', '=', 'inscripciones.idGrupos')
                ->where('grupos.idAulas', $registro->idAulas)
                ->selectRaw('count(*) as total')
                ->groupBy('inscripciones.idGrupos')
                ->pluck('total')->max() ?? 0;

            if ($datos['capacidad'] < $maximo) {
                return $this->error("La capacidad no puede ser menor que los {$maximo} alumnos ya inscritos en un grupo de esta aula.", 422,
                    ['capacidad' => ["Mínimo {$maximo}."]]);
            }
        }

        return null;
    }
}
