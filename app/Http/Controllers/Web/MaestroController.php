<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\MaestroController as MaestroNegocio;
use App\Http\Controllers\UsuarioController as UsuarioNegocio;

/** RF-03. Maestros vinculados a una cuenta con rol maestro (solo administrador). */
class MaestroController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Maestros', 'singular' => 'maestro', 'icono' => 'bi-person-workspace', 'ruta' => 'maestros',
            'api' => MaestroNegocio::class, 'id' => 'idMaestros', 'eliminar' => true, 'buscar' => true,
            'columnas' => [
                ['Nombre', fn ($m) => $this->nombreCompleto($m, 'Nombre')],
                ['Cuenta', fn ($m) => $m->usuario->Usuario ?? ''],
                ['Teléfono', fn ($m) => $m->telefono ?? '—'],
            ],
            'campos' => [
                ['name' => 'idUsuarios', 'label' => 'Cuenta de usuario (rol maestro)', 'regla' => 'Cada cuenta solo puede asignarse a un maestro.', 'tipo' => 'select', 'req' => true, 'col' => 12],
                ['name' => 'Nombre', 'formato' => 'nombre', 'label' => 'Nombre', 'tipo' => 'text', 'req' => true, 'max' => 50, 'col' => 4],
                ['name' => 'ap_paterno', 'formato' => 'nombre', 'label' => 'Apellido paterno', 'tipo' => 'text', 'req' => true, 'max' => 50, 'col' => 4],
                ['name' => 'ap_materno', 'formato' => 'nombre', 'label' => 'Apellido materno', 'tipo' => 'text', 'max' => 50, 'col' => 4],
                ['name' => 'telefono', 'formato' => 'telefono', 'label' => 'Teléfono', 'tipo' => 'text', 'max' => 15, 'col' => 4],
            ],
        ];
    }

    protected function opcionesCampos(): array
    {
        return ['idUsuarios' => $this->opciones(UsuarioNegocio::class, 'idUsuarios', fn ($u) => $u->Usuario.($u->activo ? '' : ' (inactiva)'), ['rol' => 'maestro'])];
    }
}
