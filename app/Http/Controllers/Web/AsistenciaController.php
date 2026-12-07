<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\AsistenciaController as AsistenciaNegocio;
use App\Http\Controllers\CicloController as CicloNegocio;
use App\Http\Controllers\GrupoController as GrupoNegocio;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** RF-10 y RF-11. Pase de lista (guardado por lote vía fetch/JSON) e historial de asistencias. */
class AsistenciaController extends WebController
{
    private function grupos(): array
    {
        return $this->opciones(GrupoNegocio::class, 'idGrupos',
            fn ($g) => ($g->ciclo->Nombre ?? '').' · '.($g->grado->Numero ?? '').'.° '.$g->nombre_Grupo);
    }

    public function pase(Request $request)
    {
        $grupos = $this->grupos();
        $idGrupos = $request->input('idGrupos') ?: (count($grupos) === 1 ? array_key_first($grupos) : null);
        $fecha = $request->input('fecha') ?: Carbon::today()->toDateString();
        $pase = $idGrupos
            ? $this->datos($this->llamar(AsistenciaNegocio::class, 'pase', ['idGrupos' => $idGrupos, 'fecha' => $fecha]))
            : null;

        return view('asistencias.pase', compact('grupos', 'idGrupos', 'fecha', 'pase'));
    }

    /** Guarda el lote en una transacción (lo consume funciones.js con fetch; responde el mismo JSON de negocio). */
    public function guardarLote()
    {
        return $this->llamar(AsistenciaNegocio::class, 'guardarLote', mismaPeticion: true);
    }

    public function historial(Request $request)
    {
        return view('historial.index', [
            'paginador' => $this->lista(AsistenciaNegocio::class, $request->query()),
            'grupos' => $this->grupos(),
            'ciclos' => $this->opciones(CicloNegocio::class, 'idCiclos_escolares', fn ($c) => $c->Nombre),
            'estados' => ['Presente' => 'Presente', 'Ausente' => 'Ausente', 'Retardo' => 'Retardo', 'Justificada' => 'Justificada'],
        ]);
    }
}
