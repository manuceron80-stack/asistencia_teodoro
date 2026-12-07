<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\CicloController as CicloNegocio;
use App\Http\Controllers\GrupoController as GrupoNegocio;
use App\Http\Controllers\InscripcionController as InscripcionNegocio;

/** RF-08. Inscripciones: capacidad del aula, número de lista único, ciclo del grupo (todo en el controlador de negocio). */
class InscripcionController extends WebController
{
    private function grupos(): array
    {
        return $this->opciones(GrupoNegocio::class, 'idGrupos',
            fn ($g) => ($g->ciclo->Nombre ?? '').' · '.($g->grado->Numero ?? '').'.° '.$g->nombre_Grupo);
    }

    public function index()
    {
        $q = request()->query();

        return view('inscripciones.index', [
            'paginador' => $this->lista(InscripcionNegocio::class, $q),
            'grupos' => $this->grupos(),
            'ciclos' => $this->opciones(CicloNegocio::class, 'idCiclos_escolares', fn ($c) => $c->Nombre),
        ]);
    }

    public function create()
    {
        $alumnos = $this->opciones(\App\Http\Controllers\AlumnoController::class, 'idAlumnos',
            fn ($a) => $this->nombreCompleto($a).' — '.$a->CURP, ['activo' => 1]);

        return view('inscripciones.create', ['alumnos' => $alumnos, 'grupos' => $this->grupos()]);
    }

    public function store()
    {
        return $this->resultado($this->llamar(InscripcionNegocio::class, 'store', mismaPeticion: true), route('inscripciones.index'));
    }

    public function edit(int $id)
    {
        $registro = \App\Models\Inscripcion::with('alumno', 'grupo.grado', 'ciclo')->findOrFail($id);

        return view('inscripciones.edit', ['registro' => $registro]);
    }

    public function update(int $id)
    {
        return $this->resultado($this->llamar(InscripcionNegocio::class, 'update', params: ['id' => $id], mismaPeticion: true), route('inscripciones.index'));
    }

    public function destroy(int $id)
    {
        return $this->resultado($this->llamar(InscripcionNegocio::class, 'destroy', params: ['id' => $id], mismaPeticion: true), route('inscripciones.index'));
    }
}
