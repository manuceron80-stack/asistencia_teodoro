<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\MotivoJustificacionController as MotivoNegocio;

/** RF-17. Catálogo de motivos de justificación. */
class MotivoController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Motivos de justificación', 'singular' => 'motivo', 'icono' => 'bi-chat-left-text', 'ruta' => 'motivos',
            'api' => MotivoNegocio::class, 'id' => 'idMotivos_justificacion', 'eliminar' => true, 'buscar' => true,
            'columnas' => [
                ['Nombre', fn ($x) => $x->nombre],
                ['Descripción', fn ($x) => $x->descripcion ?? '—'],
            ],
            'campos' => [
                ['name' => 'nombre', 'formato' => 'alfanum', 'label' => 'Nombre', 'regla' => 'No puede repetirse.', 'tipo' => 'text', 'req' => true, 'max' => 50, 'col' => 6],
                ['name' => 'descripcion', 'formato' => 'texto', 'label' => 'Descripción', 'tipo' => 'text', 'max' => 150, 'col' => 12],
            ],
        ];
    }
}
