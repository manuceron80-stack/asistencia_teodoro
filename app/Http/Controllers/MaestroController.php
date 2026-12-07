<?php

namespace App\Http\Controllers;

use App\Support\Formato;

use App\Models\Maestro;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** RF-03. Maestros: vinculados a una cuenta de Usuario con rol maestro (RN-05). */
class MaestroController extends CatalogoController
{
    protected function modelo(): string
    {
        return Maestro::class;
    }

    protected function relaciones(): array
    {
        return ['usuario:idUsuarios,Usuario,activo'];
    }

    protected function columnasBusqueda(): array
    {
        return ['Nombre', 'ap_paterno', 'ap_materno', 'telefono'];
    }

    protected function ordenar(\Illuminate\Database\Eloquent\Builder $consulta): \Illuminate\Database\Eloquent\Builder
    {
        return $consulta->orderBy('ap_paterno')->orderBy('Nombre');
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [
            'idUsuarios' => ['required', 'integer', 'exists:usuarios,idUsuarios',
                Rule::unique('maestros', 'idUsuarios')->ignore($registro?->idMaestros, 'idMaestros')],
            'Nombre' => ['required', 'string', 'max:50', Formato::NOMBRE],
            'ap_paterno' => ['required', 'string', 'max:50', Formato::NOMBRE],
            'ap_materno' => ['nullable', 'string', 'max:50', Formato::NOMBRE],
            'telefono' => ['nullable', 'string', 'max:15', Formato::TELEFONO],
        ];
    }

    protected function validarNegocio(array $datos, ?Model $registro): ?JsonResponse
    {
        if (Usuario::whereKey($datos['idUsuarios'])->value('rol') !== 'maestro') {
            return $this->error('La cuenta vinculada debe tener rol maestro.', 422, ['idUsuarios' => ['Cuenta no válida para maestro.']]);
        }

        return null;
    }
}