<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\AlumnoController as AlumnoNegocio;
use App\Http\Controllers\GrupoController as GrupoNegocio;
use App\Http\Controllers\TutorController as TutorNegocio;

/** RF-07. Alumnos: no se eliminan, se desactivan. El maestro solo ve los de sus grupos. */
class AlumnoController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Alumnos', 'singular' => 'alumno', 'icono' => 'bi-mortarboard', 'ruta' => 'alumnos',
            'api' => AlumnoNegocio::class, 'id' => 'idAlumnos', 'eliminar' => false, 'buscar' => true,
            'columnas' => [
                ['Alumno', fn ($a) => $this->nombreCompleto($a)],
                ['CURP', fn ($a) => $a->CURP],
                ['Tutor', fn ($a) => $this->nombreCompleto($a->tutor ?? null)],
                ['Grupo(s)', fn ($a) => collect($a->inscripciones ?? [])->map(fn ($i) => ($i->ciclo->Nombre ?? '').' · '.($i->grupo->nombre_Grupo ?? ''))->implode(', ') ?: 'Sin inscripción'],
                ['Estado', fn ($a) => $a->activo ? 'Activo' : 'Inactivo'],
            ],
            'campos' => [
                ['name' => 'idTutores', 'label' => 'Tutor', 'tipo' => 'select', 'req' => true, 'col' => 12],
                ['name' => 'CURP', 'formato' => 'curp', 'label' => 'CURP', 'regla' => 'Exactamente 18 caracteres alfanuméricos en mayúsculas con el formato oficial (ej. GOMA120315HDFLRN09). No puede repetirse.', 'tipo' => 'text', 'req' => true, 'max' => 18, 'col' => 4],
                ['name' => 'nombre', 'formato' => 'nombre', 'label' => 'Nombre', 'tipo' => 'text', 'req' => true, 'max' => 50, 'col' => 4],
                ['name' => 'ap_paterno', 'formato' => 'nombre', 'label' => 'Apellido paterno', 'tipo' => 'text', 'req' => true, 'max' => 50, 'col' => 4],
                ['name' => 'ap_materno', 'formato' => 'nombre', 'label' => 'Apellido materno', 'tipo' => 'text', 'max' => 50, 'col' => 4],
                ['name' => 'fecha_nacimiento', 'label' => 'Fecha de nacimiento', 'regla' => 'Debe ser anterior a hoy.', 'tipo' => 'date', 'req' => true, 'col' => 4],
                ['name' => 'activo', 'label' => 'Alumno activo', 'tipo' => 'checkbox', 'default' => true, 'col' => 4],
            ],
        ];
    }

    protected function opcionesCampos(): array
    {
        return ['idTutores' => $this->opciones(TutorNegocio::class, 'idTutores', fn ($t) => $this->nombreCompleto($t))];
    }

    protected function filtros(): array
    {
        return [
            'idGrupos' => ['label' => 'Grupo', 'opciones' => $this->opciones(GrupoNegocio::class, 'idGrupos', fn ($g) => ($g->ciclo->Nombre ?? '').' · '.($g->grado->Numero ?? '').'.° '.$g->nombre_Grupo)],
            'activo' => ['label' => 'Estado', 'opciones' => ['1' => 'Activo', '0' => 'Inactivo']],
        ];
    }
}
