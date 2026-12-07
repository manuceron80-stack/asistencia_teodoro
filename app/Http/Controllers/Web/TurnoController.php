<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\TurnoController as TurnoNegocio;

/** RF-18. Turnos; la salida debe ser posterior a la entrada. */
class TurnoController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Turnos', 'singular' => 'turno', 'icono' => 'bi-clock', 'ruta' => 'turnos',
            'api' => TurnoNegocio::class, 'id' => 'idTurnos', 'eliminar' => true, 'buscar' => true,
            'columnas' => [
                ['Nombre', fn ($t) => $t->nombre],
                ['Entrada', fn ($t) => substr($t->hora_entrada, 0, 5)],
                ['Salida', fn ($t) => substr($t->hora_salida, 0, 5)],
            ],
            'campos' => [
                ['name' => 'nombre', 'formato' => 'alfanum', 'label' => 'Nombre', 'regla' => 'No puede repetirse.', 'tipo' => 'text', 'req' => true, 'max' => 45, 'col' => 6],
                ['name' => 'hora_entrada', 'label' => 'Hora de entrada', 'tipo' => 'time', 'req' => true, 'col' => 3],
                ['name' => 'hora_salida', 'label' => 'Hora de salida', 'regla' => 'Debe ser posterior a la hora de entrada.', 'tipo' => 'time', 'req' => true, 'col' => 3],
            ],
        ];
    }
}
