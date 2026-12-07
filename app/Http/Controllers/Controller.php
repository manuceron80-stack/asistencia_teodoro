<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondeJson;
use App\Models\Asistencia;
use App\Models\Grupo;
use App\Models\Maestro;
use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    use RespondeJson;

    protected function usuario(): Usuario
    {
        return Auth::user();
    }

    protected function esAdmin(): bool
    {
        return Auth::user()?->rol === 'administrador';
    }

    /** Maestro asociado al usuario autenticado (null para administradores). */
    protected function maestroActual(): ?Maestro
    {
        return $this->esAdmin() ? null : Maestro::where('idUsuarios', Auth::id())->first();
    }

    /** RN-18: grupos que el usuario puede consultar (todos para el administrador; los propios para el maestro). */
    protected function gruposPermitidos(): Builder
    {
        $consulta = Grupo::query();

        return $this->esAdmin() ? $consulta : $consulta->where('idMaestros', $this->maestroActual()?->idMaestros ?? 0);
    }

    /** Asistencias de los grupos que el usuario puede consultar. */
    protected function asistenciasPermitidas(): Builder
    {
        return Asistencia::query()->whereHas('inscripcion',
            fn ($q) => $q->whereIn('idGrupos', $this->gruposPermitidos()->select('idGrupos')));
    }

    protected function autorizarGrupo(int|Grupo $grupo): Grupo
    {
        $grupo = $grupo instanceof Grupo ? $grupo : Grupo::findOrFail($grupo);
        abort_unless($this->gruposPermitidos()->whereKey($grupo->idGrupos)->exists(), 403, 'No tiene acceso a este grupo.');

        return $grupo;
    }

    /** Lista paginada ({items, meta}) o completa con ?todos=1 (para llenar selects). */
    protected function listar(Builder $consulta, Request $request): JsonResponse
    {
        if ($request->boolean('todos')) {
            return $this->ok(['items' => $consulta->get()]);
        }

        $paginador = $consulta->paginate(min(max((int) $request->input('por_pagina', 15), 1), 100));

        return $this->ok($this->formatoPagina($paginador));
    }

    protected function formatoPagina(LengthAwarePaginator $p): array
    {
        return [
            'items' => $p->items(),
            'meta' => ['pagina' => $p->currentPage(), 'por_pagina' => $p->perPage(), 'total' => $p->total(), 'ultima_pagina' => $p->lastPage()],
        ];
    }
}
