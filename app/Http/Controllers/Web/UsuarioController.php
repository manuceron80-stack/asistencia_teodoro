<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\UsuarioController as UsuarioNegocio;
use Illuminate\Http\Request;

/** RF-02. Cuentas de acceso (solo administrador). Se desactivan, no se eliminan. */
class UsuarioController extends ModuloController
{
    protected function modulo(): array
    {
        return [
            'titulo' => 'Usuarios', 'singular' => 'usuario', 'icono' => 'bi-person-badge', 'ruta' => 'usuarios',
            'api' => UsuarioNegocio::class, 'id' => 'idUsuarios', 'eliminar' => false, 'buscar' => true,
            'columnas' => [
                ['Usuario', fn ($u) => $u->Usuario],
                ['Rol', fn ($u) => ucfirst($u->rol)],
                ['Estado', fn ($u) => $u->activo ? 'Activo' : 'Inactivo'],
            ],
            'campos' => [
                ['name' => 'Usuario', 'formato' => 'usuario', 'label' => 'Usuario', 'regla' => 'No puede repetirse.', 'tipo' => 'text', 'req' => true, 'max' => 50, 'ayuda' => 'Letras, números, punto, guion y guion bajo (mínimo 3).', 'col' => 6],
                ['name' => 'rol', 'label' => 'Rol', 'regla' => 'Administrador o maestro.', 'tipo' => 'select', 'req' => true, 'col' => 6],
                ['name' => 'password', 'label' => 'Contraseña', 'tipo' => 'password', 'req' => true, 'max' => 100, 'solo_crear' => true, 'ayuda' => 'Mínimo 8 caracteres.', 'col' => 6],
                ['name' => 'activo', 'label' => 'Cuenta activa', 'tipo' => 'checkbox', 'default' => true, 'col' => 6],
            ],
        ];
    }

    protected function opcionesCampos(): array
    {
        return ['rol' => ['administrador' => 'Administrador', 'maestro' => 'Maestro']];
    }

    protected function filtros(): array
    {
        return [
            'rol' => ['label' => 'Rol', 'regla' => 'Administrador o maestro.', 'opciones' => ['administrador' => 'Administrador', 'maestro' => 'Maestro']],
            'activo' => ['label' => 'Estado', 'opciones' => ['1' => 'Activo', '0' => 'Inactivo']],
        ];
    }

    /** El administrador restablece la contraseña de una cuenta. */
    public function restablecer(Request $request, int $id)
    {
        $r = $this->llamar(UsuarioNegocio::class, 'restablecerContrasena', params: ['id' => $id], mismaPeticion: true);

        return $this->resultado($r, route('usuarios.edit', $id));
    }
}
