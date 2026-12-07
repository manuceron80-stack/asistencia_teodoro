<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\GradoController as GradoNegocio;

/** RF-05. Catálogo de grados (1 a 6). */
class GradoController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Grados', 'singular' => 'grado', 'icono' => 'bi-list-ol', 'ruta' => 'grados',
            'api' => GradoNegocio::class, 'id' => 'idGrados', 'eliminar' => true, 'buscar' => true,
            'columnas' => [
                ['Número', fn ($g) => $g->Numero],
                ['Descripción', fn ($g) => $g->descripcion ?? '—'],
            ],
            'campos' => [
                ['name' => 'Numero', 'label' => 'Número (1 a 6)', 'regla' => 'Entero de 1 a 6. No puede repetirse.', 'tipo' => 'number', 'req' => true, 'min' => 1, 'max' => 6, 'col' => 4],
                ['name' => 'descripcion', 'formato' => 'texto', 'label' => 'Descripción', 'tipo' => 'text', 'max' => 45, 'col' => 8],
            ],
        ];
    }
}
