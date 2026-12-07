<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\CicloController as CicloNegocio;
use App\Http\Controllers\DiaNoLaborableController as DiaNegocio;

/** RF-16. Calendario: días no laborables por ciclo (bloquean la captura de asistencia). */
class DiaNoLaborableController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Días no laborables', 'singular' => 'día no laborable', 'icono' => 'bi-calendar-x', 'ruta' => 'dias-no-laborables',
            'api' => DiaNegocio::class, 'id' => 'idDias_no_laborables', 'eliminar' => true, 'buscar' => true,
            'columnas' => [
                ['Fecha', fn ($d) => $d->fecha],
                ['Motivo', fn ($d) => $d->motivo],
                ['Ciclo', fn ($d) => $d->ciclo->Nombre ?? ''],
            ],
            'campos' => [
                ['name' => 'idCiclos_escolares', 'label' => 'Ciclo escolar', 'tipo' => 'select', 'req' => true, 'col' => 4],
                ['name' => 'fecha', 'label' => 'Fecha', 'regla' => 'No puede repetirse dentro del mismo ciclo.', 'tipo' => 'date', 'req' => true, 'col' => 3],
                ['name' => 'motivo', 'formato' => 'texto', 'label' => 'Motivo', 'tipo' => 'text', 'req' => true, 'max' => 100, 'col' => 5],
            ],
        ];
    }

    private function ciclos(): array
    {
        return $this->opciones(CicloNegocio::class, 'idCiclos_escolares', fn ($c) => $c->Nombre);
    }

    protected function opcionesCampos(): array
    {
        return ['idCiclos_escolares' => $this->ciclos()];
    }

    protected function filtros(): array
    {
        return ['idCiclos_escolares' => ['label' => 'Ciclo', 'opciones' => $this->ciclos()]];
    }
}
