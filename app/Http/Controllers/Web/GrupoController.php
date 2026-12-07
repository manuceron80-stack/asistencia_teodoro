<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\AulaController as AulaNegocio;
use App\Http\Controllers\CicloController as CicloNegocio;
use App\Http\Controllers\GradoController as GradoNegocio;
use App\Http\Controllers\GrupoController as GrupoNegocio;
use App\Http\Controllers\MaestroController as MaestroNegocio;
use App\Http\Controllers\TurnoController as TurnoNegocio;

/** RF-06 y RF-09. Grupos (admin: alta/edición; maestro: solo su grupo, con su lista de alumnos). */
class GrupoController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Grupos', 'singular' => 'grupo', 'icono' => 'bi-collection', 'ruta' => 'grupos',
            'api' => GrupoNegocio::class, 'id' => 'idGrupos', 'eliminar' => true, 'buscar' => true,
            'columnas' => [
                ['Grupo', fn ($g) => ($g->grado->Numero ?? '').'.° '.$g->nombre_Grupo],
                ['Ciclo', fn ($g) => $g->ciclo->Nombre ?? ''],
                ['Maestro', fn ($g) => $this->nombreCompleto($g->maestro ?? null, 'Nombre')],
                ['Turno', fn ($g) => $g->turno->nombre ?? ''],
                ['Aula', fn ($g) => ($g->aula->nombre ?? '').' ('.($g->inscripciones_count ?? 0).'/'.($g->aula->capacidad ?? '?').')'],
            ],
            'campos' => [
                ['name' => 'idCiclos_escolares', 'label' => 'Ciclo escolar', 'tipo' => 'select', 'req' => true, 'col' => 4],
                ['name' => 'idGrados', 'label' => 'Grado', 'tipo' => 'select', 'req' => true, 'col' => 4],
                ['name' => 'nombre_Grupo', 'formato' => 'alfanum', 'label' => 'Nombre del grupo', 'regla' => 'No puede repetirse en el mismo grado, ciclo y turno.', 'tipo' => 'text', 'req' => true, 'max' => 45, 'ayuda' => 'Ej. A', 'col' => 4],
                ['name' => 'idMaestros', 'label' => 'Maestro', 'regla' => 'Un maestro solo puede tener un grupo por ciclo escolar.', 'tipo' => 'select', 'req' => true, 'col' => 4],
                ['name' => 'idTurnos', 'label' => 'Turno', 'tipo' => 'select', 'req' => true, 'col' => 4],
                ['name' => 'idAulas', 'label' => 'Aula', 'tipo' => 'select', 'req' => true, 'col' => 4],
            ],
        ];
    }

    private function ciclos(): array
    {
        return $this->opciones(CicloNegocio::class, 'idCiclos_escolares', fn ($c) => $c->Nombre);
    }

    protected function opcionesCampos(): array
    {
        return [
            'idCiclos_escolares' => $this->ciclos(),
            'idGrados' => $this->opciones(GradoNegocio::class, 'idGrados', fn ($g) => $g->Numero.'.° '.($g->descripcion ?? '')),
            'idMaestros' => $this->opciones(MaestroNegocio::class, 'idMaestros', fn ($m) => $this->nombreCompleto($m, 'Nombre')),
            'idTurnos' => $this->opciones(TurnoNegocio::class, 'idTurnos', fn ($t) => $t->nombre),
            'idAulas' => $this->opciones(AulaNegocio::class, 'idAulas', fn ($a) => $a->nombre.' (cap. '.$a->capacidad.')'),
        ];
    }

    protected function filtros(): array
    {
        return ['idCiclos_escolares' => ['label' => 'Ciclo', 'opciones' => $this->ciclos()]];
    }

    /** RF-09. Detalle del grupo con sus alumnos por número de lista (maestro: 403 si no es suyo). */
    public function show(int $id)
    {
        $d = $this->datos($this->llamar(GrupoNegocio::class, 'alumnos', params: ['id' => $id]));

        return view('grupos.show', ['m' => $this->modulo(), 'grupo' => $d->grupo, 'inscripciones' => $d->items]);
    }
}
