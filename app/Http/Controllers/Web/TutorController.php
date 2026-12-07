<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\TutorController as TutorNegocio;

/** RF-15. Tutores. El maestro solo consulta los de sus grupos; el administrador administra. */
class TutorController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Tutores', 'singular' => 'tutor', 'icono' => 'bi-people', 'ruta' => 'tutores',
            'api' => TutorNegocio::class, 'id' => 'idTutores', 'eliminar' => true, 'buscar' => true,
            'columnas' => [
                ['Nombre', fn ($t) => $this->nombreCompleto($t)],
                ['Teléfono', fn ($t) => $t->telefono],
                ['Alumnos', fn ($t) => $t->alumnos_count ?? 0],
            ],
            'campos' => [
                ['name' => 'nombre', 'formato' => 'nombre', 'label' => 'Nombre', 'tipo' => 'text', 'req' => true, 'max' => 50, 'col' => 4],
                ['name' => 'ap_paterno', 'formato' => 'nombre', 'label' => 'Apellido paterno', 'tipo' => 'text', 'req' => true, 'max' => 50, 'col' => 4],
                ['name' => 'ap_materno', 'formato' => 'nombre', 'label' => 'Apellido materno', 'tipo' => 'text', 'max' => 50, 'col' => 4],
                ['name' => 'telefono', 'formato' => 'telefono', 'label' => 'Teléfono', 'tipo' => 'text', 'req' => true, 'max' => 15, 'col' => 4],
            ],
        ];
    }
}
