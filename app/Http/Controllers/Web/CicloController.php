<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\CicloController as CicloNegocio;

/** RF-04. Ciclos escolares; solo uno activo a la vez. */
class CicloController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Ciclos escolares', 'singular' => 'ciclo escolar', 'icono' => 'bi-calendar3', 'ruta' => 'ciclos',
            'api' => CicloNegocio::class, 'id' => 'idCiclos_escolares', 'eliminar' => true, 'buscar' => true,
            'columnas' => [
                ['Nombre', fn ($c) => $c->Nombre],
                ['Inicio', fn ($c) => $c->fecha_inicio],
                ['Fin', fn ($c) => $c->fecha_fin],
                ['Estado', fn ($c) => $c->activo ? 'Activo' : 'Inactivo'],
            ],
            'campos' => [
                ['name' => 'Nombre', 'formato' => 'alfanum', 'label' => 'Nombre', 'regla' => 'No puede repetirse.', 'tipo' => 'text', 'req' => true, 'max' => 45, 'ayuda' => 'Ej. 2026-2027', 'col' => 6],
                ['name' => 'fecha_inicio', 'label' => 'Fecha de inicio', 'tipo' => 'date', 'req' => true, 'col' => 3],
                ['name' => 'fecha_fin', 'label' => 'Fecha de fin', 'regla' => 'Debe ser posterior a la fecha de inicio.', 'tipo' => 'date', 'req' => true, 'col' => 3],
                ['name' => 'activo', 'label' => 'Ciclo activo', 'tipo' => 'checkbox', 'default' => false, 'ayuda' => 'Solo puede haber un ciclo activo.', 'col' => 12],
            ],
        ];
    }
}
