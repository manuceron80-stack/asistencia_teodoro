<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\CicloController as CicloNegocio;
use App\Http\Controllers\GrupoController as GrupoNegocio;
use App\Http\Controllers\ReportesController as ReportesNegocio;
use App\Services\ReporteService;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** RF-19. Reportes en pantalla, PDF y Excel con los mismos filtros y permisos. */
class ReporteController extends WebController
{
    public function index(Request $request)
    {
        $error = null;
        $r = null;
        try {
            $r = $this->datos($this->llamar(ReportesNegocio::class, 'index', $request->query()));
        } catch (HttpException $e) {
            if ($e->getStatusCode() !== 422) {
                throw $e;
            }
            $error = $e->getMessage();
        }

        return view('reportes.index', [
            'r' => $r,
            'error' => $error,
            'periodos' => ['dia' => 'Día', 'semana' => 'Semana', 'quincena' => 'Quincena', 'mes' => 'Mes', 'rango' => 'Rango de fechas', 'ciclo' => 'Ciclo completo'],
            'grupos' => $this->opciones(GrupoNegocio::class, 'idGrupos', fn ($g) => ($g->ciclo->Nombre ?? '').' · '.($g->grado->Numero ?? '').'.° '.$g->nombre_Grupo),
            'ciclos' => $this->opciones(CicloNegocio::class, 'idCiclos_escolares', fn ($c) => $c->Nombre),
            'periodosValidos' => ReporteService::PERIODOS,
        ]);
    }

    public function exportar()
    {
        return $this->llamar(ReportesNegocio::class, 'exportar', mismaPeticion: true);
    }
}
