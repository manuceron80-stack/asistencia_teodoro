<?php

namespace App\Http\Controllers;

use App\Support\Formato;

use App\Models\CicloEscolar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** RF-04. Ciclos escolares; solo uno activo a la vez y sin cambios automáticos a ciclos históricos. */
class CicloController extends CatalogoController
{
    protected function modelo(): string
    {
        return CicloEscolar::class;
    }

    protected function columnasBusqueda(): array
    {
        return ['Nombre'];
    }

    protected function ordenar(\Illuminate\Database\Eloquent\Builder $consulta): \Illuminate\Database\Eloquent\Builder
    {
        return $consulta->orderByDesc('fecha_inicio');
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [
            'Nombre' => ['required', 'string', 'max:45', Formato::ALFANUMERICO, Rule::unique('ciclos_escolares', 'Nombre')->ignore($registro?->idCiclos_escolares, 'idCiclos_escolares')],
            'fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'fecha_fin' => ['required', 'date_format:Y-m-d', 'after:fecha_inicio'],
            'activo' => ['required', 'boolean'],
        ];
    }

    protected function validarNegocio(array $datos, ?Model $registro): ?JsonResponse
    {
        if ($datos['activo']) {
            $otroActivo = CicloEscolar::where('activo', 1)
                ->when($registro, fn ($q) => $q->where('idCiclos_escolares', '!=', $registro->idCiclos_escolares))
                ->exists();
            if ($otroActivo) {
                return $this->error('Ya existe otro ciclo activo. Desactívelo manualmente antes de activar este.', 409);
            }
        }

        return null;
    }
}
