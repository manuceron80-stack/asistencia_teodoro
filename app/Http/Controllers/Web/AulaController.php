<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\AulaController as AulaNegocio;

/** RF-18. Aulas; la capacidad no puede quedar por debajo de los alumnos inscritos. */
class AulaController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Aulas', 'singular' => 'aula', 'icono' => 'bi-door-open', 'ruta' => 'aulas',
            'api' => AulaNegocio::class, 'id' => 'idAulas', 'eliminar' => true, 'buscar' => true,
            'columnas' => [
                ['Nombre', fn ($a) => $a->nombre],
                ['Capacidad', fn ($a) => $a->capacidad],
                ['Descripción', fn ($a) => $a->descripcion ?? '—'],
            ],
            'campos' => [
                ['name' => 'nombre', 'formato' => 'alfanum', 'label' => 'Nombre', 'regla' => 'No puede repetirse.', 'tipo' => 'text', 'req' => true, 'max' => 45, 'col' => 5],
                ['name' => 'capacidad', 'label' => 'Capacidad', 'regla' => 'Número entero de 1 a 200.', 'tipo' => 'number', 'req' => true, 'min' => 1, 'max' => 200, 'col' => 3],
                ['name' => 'descripcion', 'formato' => 'texto', 'label' => 'Descripción', 'tipo' => 'text', 'max' => 150, 'col' => 12],
            ],
        ];
    }
}
