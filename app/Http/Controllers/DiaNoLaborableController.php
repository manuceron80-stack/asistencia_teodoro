<?php

namespace App\Http\Controllers;

use App\Support\Formato;

use App\Models\Asistencia;
use App\Models\CicloEscolar;
use App\Models\DiaNoLaborable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** RF-16. Calendario: fechas de suspensión por ciclo; bloquean la captura de asistencia. */
class DiaNoLaborableController extends CatalogoController
{
    protected function modelo(): string
    {
        return DiaNoLaborable::class;
    }

    protected function relaciones(): array
    {
        return ['ciclo:idCiclos_escolares,Nombre'];
    }

    protected function columnasBusqueda(): array
    {
        return ['motivo'];
    }

    protected function consultaBase(Request $request): Builder
    {
        return DiaNoLaborable::query()->when($request->filled('idCiclos_escolares'),
            fn ($q) => $q->where('idCiclos_escolares', $request->integer('idCiclos_escolares')));
    }

    protected function ordenar(\Illuminate\Database\Eloquent\Builder $consulta): \Illuminate\Database\Eloquent\Builder
    {
        return $consulta->orderBy('fecha');
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [
            'idCiclos_escolares' => ['required', 'integer', 'exists:ciclos_escolares,idCiclos_escolares'],
            'fecha' => ['required', 'date_format:Y-m-d', Rule::unique('dias_no_laborables', 'fecha')
                ->where('idCiclos_escolares', $request->input('idCiclos_escolares'))
                ->ignore($registro?->idDias_no_laborables, 'idDias_no_laborables')],
            'motivo' => ['required', 'string', 'max:100', Formato::SIN_HTML],
        ];
    }

    protected function validarNegocio(array $datos, ?Model $registro): ?JsonResponse
    {
        $ciclo = CicloEscolar::find($datos['idCiclos_escolares']);
        if ($datos['fecha'] < $ciclo->fecha_inicio->toDateString() || $datos['fecha'] > $ciclo->fecha_fin->toDateString()) {
            return $this->error('La fecha debe estar dentro del ciclo escolar.', 422, ['fecha' => ['Fuera del ciclo.']]);
        }

        $yaCapturada = Asistencia::where('fecha', $datos['fecha'])
            ->whereHas('inscripcion', fn ($q) => $q->where('idCiclos_escolares', $datos['idCiclos_escolares']))
            ->exists();
        if ($yaCapturada) {
            return $this->error('Ya existen asistencias capturadas en esa fecha; no puede marcarse como no laborable.', 409);
        }

        return null;
    }
}
