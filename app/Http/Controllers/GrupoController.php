<?php

namespace App\Http\Controllers;

use App\Support\Formato;

use App\Models\Aula;
use App\Models\Grupo;
use App\Models\Inscripcion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** RF-06 y RF-09. Grupos: un maestro, grado, ciclo, turno y aula válidos. */
class GrupoController extends CatalogoController
{
    protected function modelo(): string
    {
        return Grupo::class;
    }

    protected function relaciones(): array
    {
        return ['maestro:idMaestros,Nombre,ap_paterno,ap_materno', 'grado', 'ciclo', 'turno', 'aula'];
    }

    protected function columnasBusqueda(): array
    {
        return ['nombre_Grupo'];
    }

    protected function consultaBase(Request $request): Builder
    {
        return $this->gruposPermitidos()->withCount('inscripciones')
            ->when($request->filled('idCiclos_escolares'), fn ($q) => $q->where('idCiclos_escolares', $request->integer('idCiclos_escolares')))
            ->when($request->filled('idGrados'), fn ($q) => $q->where('idGrados', $request->integer('idGrados')));
    }

    protected function ordenar(\Illuminate\Database\Eloquent\Builder $consulta): \Illuminate\Database\Eloquent\Builder
    {
        return $consulta->orderByDesc('idCiclos_escolares')->orderBy('idGrados')->orderBy('nombre_Grupo');
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        $ignorar = fn ($regla) => $regla->ignore($registro?->idGrupos, 'idGrupos');
        $ciclo = $request->input('idCiclos_escolares');

        return [
            'idMaestros' => ['required', 'integer', 'exists:maestros,idMaestros',
                $ignorar(Rule::unique('grupos', 'idMaestros')->where('idCiclos_escolares', $ciclo))],
            'idGrados' => ['required', 'integer', 'exists:grados,idGrados'],
            'idCiclos_escolares' => ['required', 'integer', 'exists:ciclos_escolares,idCiclos_escolares'],
            'idTurnos' => ['required', 'integer', 'exists:turnos,idTurnos'],
            'idAulas' => ['required', 'integer', 'exists:aulas,idAulas'],
            'nombre_Grupo' => ['required', 'string', 'max:45', Formato::ALFANUMERICO,
                $ignorar(Rule::unique('grupos', 'nombre_Grupo')->where('idGrados', $request->input('idGrados'))
                    ->where('idCiclos_escolares', $ciclo)->where('idTurnos', $request->input('idTurnos')))],
        ];
    }

    protected function validarNegocio(array $datos, ?Model $registro): ?JsonResponse
    {
        // Un aula no puede alojar dos grupos en el mismo ciclo y turno.
        $aulaOcupada = Grupo::where('idAulas', $datos['idAulas'])
            ->where('idCiclos_escolares', $datos['idCiclos_escolares'])
            ->where('idTurnos', $datos['idTurnos'])
            ->when($registro, fn ($q) => $q->whereKeyNot($registro->idGrupos))
            ->exists();
        if ($aulaOcupada) {
            return $this->error('El aula ya está asignada a otro grupo en ese ciclo y turno.', 422, ['idAulas' => ['Aula ocupada.']]);
        }

        if ($registro) {
            $inscritos = Inscripcion::where('idGrupos', $registro->idGrupos)->count();
            if ($inscritos > 0 && (int) $datos['idCiclos_escolares'] !== (int) $registro->idCiclos_escolares) {
                return $this->error('No se puede cambiar el ciclo de un grupo con alumnos inscritos.', 409);
            }
            if ($inscritos > Aula::find($datos['idAulas'])->capacidad) {
                return $this->error('El aula no tiene capacidad para los alumnos ya inscritos.', 422, ['idAulas' => ['Capacidad insuficiente.']]);
            }
        }

        return null;
    }

    /** Un maestro solo puede ver sus propios grupos: otro grupo por URL responde 403. */
    public function show(Request $request, int $id)
    {
        $grupo = $this->autorizarGrupo($id);

        return $this->ok($this->presentar($grupo)->loadCount('inscripciones'));
    }

    /** RF-09. Alumnos inscritos del grupo, ordenados por número de lista. */
    public function alumnos(int $id)
    {
        $grupo = $this->autorizarGrupo($id);
        $inscripciones = Inscripcion::where('idGrupos', $grupo->idGrupos)
            ->with('alumno:idAlumnos,nombre,ap_paterno,ap_materno,activo,CURP')
            ->orderBy('numero_lista')->get();

        return $this->ok(['grupo' => $this->presentar($grupo), 'items' => $inscripciones]);
    }
}
