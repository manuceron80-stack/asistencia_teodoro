<?php

namespace App\Http\Controllers;

use App\Http\Requests\InscripcionRequest;
use App\Models\Alumno;
use App\Models\Asistencia;
use App\Models\Grupo;
use App\Models\Inscripcion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * RF-08. Inscripciones. El ciclo se toma del grupo (respeta la FK compuesta idGrupos+idCiclos_escolares).
 * Valida alumno activo, fechas, número de lista único y capacidad del aula.
 */
class InscripcionController extends Controller
{
    public function index(Request $request)
    {
        $consulta = Inscripcion::query()
            ->with(['alumno:idAlumnos,nombre,ap_paterno,ap_materno,CURP,activo', 'grupo:idGrupos,nombre_Grupo,idGrados', 'ciclo:idCiclos_escolares,Nombre'])
            ->whereIn('idGrupos', $this->gruposPermitidos()->select('idGrupos'))
            ->when($request->filled('idGrupos'), fn ($q) => $q->where('idGrupos', $request->integer('idGrupos')))
            ->when($request->filled('idCiclos_escolares'), fn ($q) => $q->where('idCiclos_escolares', $request->integer('idCiclos_escolares')))
            ->when(filled($request->input('buscar')), function ($q) use ($request) {
                $t = '%'.$request->input('buscar').'%';
                $q->whereHas('alumno', fn ($a) => $a->where('nombre', 'like', $t)->orWhere('ap_paterno', 'like', $t)->orWhere('CURP', 'like', $t));
            })
            ->orderBy('idGrupos')->orderBy('numero_lista');

        return $this->listar($consulta, $request);
    }

    public function store(InscripcionRequest $request)
    {
        $datos = $request->validated();

        return DB::transaction(function () use ($datos) {
            // Bloquea el grupo para que dos inscripciones simultáneas no sobrepasen la capacidad.
            $grupo = Grupo::with(['aula', 'ciclo'])->lockForUpdate()->findOrFail($datos['idGrupos']);

            if (isset($datos['idCiclos_escolares']) && (int) $datos['idCiclos_escolares'] !== (int) $grupo->idCiclos_escolares) {
                return $this->error('El ciclo escolar no coincide con el del grupo.', 422, ['idCiclos_escolares' => ['No coincide con el grupo.']]);
            }
            if (! Alumno::whereKey($datos['idAlumnos'])->value('activo')) {
                return $this->error('El alumno está inactivo.', 422, ['idAlumnos' => ['Alumno inactivo.']]);
            }
            if (Inscripcion::where('idAlumnos', $datos['idAlumnos'])->where('idCiclos_escolares', $grupo->idCiclos_escolares)->exists()) {
                return $this->error('El alumno ya está inscrito en este ciclo escolar.', 409);
            }
            if ($error = $this->validarFecha($datos['fecha_inscripcion'], $grupo)) {
                return $error;
            }

            $inscritos = Inscripcion::where('idGrupos', $grupo->idGrupos)->count();
            if ($inscritos >= $grupo->aula->capacidad) {
                return $this->error("El aula ({$grupo->aula->nombre}) alcanzó su capacidad de {$grupo->aula->capacidad} alumnos.", 409);
            }

            $numero = $datos['numero_lista'] ?? ((int) Inscripcion::where('idGrupos', $grupo->idGrupos)->max('numero_lista') + 1);
            if (Inscripcion::where('idGrupos', $grupo->idGrupos)->where('numero_lista', $numero)->exists()) {
                return $this->error('El número de lista ya está ocupado en este grupo.', 409, ['numero_lista' => ['Número ocupado.']]);
            }

            $inscripcion = Inscripcion::create([
                'idAlumnos' => $datos['idAlumnos'],
                'idGrupos' => $grupo->idGrupos,
                'idCiclos_escolares' => $grupo->idCiclos_escolares,
                'numero_lista' => $numero,
                'fecha_inscripcion' => $datos['fecha_inscripcion'],
            ]);

            return $this->creado($inscripcion->refresh()->load('alumno', 'grupo', 'ciclo'), 'Inscripción registrada');
        });
    }

    /** Solo se edita número de lista y fecha; los traslados de grupo no se permiten. */
    public function update(InscripcionRequest $request, int $id)
    {
        $datos = $request->validated();

        return DB::transaction(function () use ($datos, $id) {
            $inscripcion = Inscripcion::lockForUpdate()->findOrFail($id);
            $grupo = Grupo::with('ciclo')->findOrFail($inscripcion->idGrupos);

            if ($error = $this->validarFecha($datos['fecha_inscripcion'], $grupo)) {
                return $error;
            }
            $primera = Asistencia::where('idInscripciones', $id)->min('fecha');
            if ($primera && $datos['fecha_inscripcion'] > $primera) {
                return $this->error("La fecha no puede ser posterior a la primera asistencia registrada ({$primera}).", 422, ['fecha_inscripcion' => ['Posterior a asistencias existentes.']]);
            }
            $ocupado = Inscripcion::where('idGrupos', $inscripcion->idGrupos)->where('numero_lista', $datos['numero_lista'])->whereKeyNot($id)->exists();
            if ($ocupado) {
                return $this->error('El número de lista ya está ocupado en este grupo.', 409, ['numero_lista' => ['Número ocupado.']]);
            }

            $inscripcion->update(['numero_lista' => $datos['numero_lista'], 'fecha_inscripcion' => $datos['fecha_inscripcion']]);

            return $this->ok($inscripcion->refresh()->load('alumno', 'grupo', 'ciclo'), 'Inscripción actualizada');
        });
    }

    /** RN-16: con asistencias relacionadas la FK impide eliminar y se responde 409. */
    public function destroy(int $id)
    {
        $inscripcion = Inscripcion::findOrFail($id);
        if (Asistencia::where('idInscripciones', $id)->exists()) {
            return $this->error('No se puede eliminar: la inscripción tiene asistencias registradas.', 409);
        }
        $inscripcion->delete();

        return $this->ok(null, 'Inscripción eliminada');
    }

    private function validarFecha(string $fecha, Grupo $grupo)
    {
        if ($fecha < $grupo->ciclo->fecha_inicio->toDateString() || $fecha > $grupo->ciclo->fecha_fin->toDateString()) {
            return $this->error('La fecha de inscripción debe estar dentro del ciclo escolar.', 422, ['fecha_inscripcion' => ['Fuera del ciclo.']]);
        }

        return null;
    }
}
