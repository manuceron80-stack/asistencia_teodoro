<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\CicloEscolar;
use App\Models\Grupo;
use App\Models\Inscripcion;
use App\Models\Maestro;
use App\Services\ReporteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** RF-19. Dashboard y reportes con los mismos filtros y permisos para pantalla, PDF y Excel. */
class ReportesController extends Controller
{
    public function __construct(private ReporteService $reportes)
    {
    }

    public function dashboard()
    {
        $ciclo = CicloEscolar::where('activo', 1)->first();
        $grupos = $this->gruposPermitidos()->when($ciclo, fn ($q) => $q->where('idCiclos_escolares', $ciclo->idCiclos_escolares));
        $idsGrupos = (clone $grupos)->pluck('idGrupos')->all();

        $alumnos = $this->esAdmin() && ! $ciclo
            ? Alumno::where('activo', 1)->count()
            : Inscripcion::whereIn('idGrupos', $idsGrupos)->whereHas('alumno', fn ($q) => $q->where('activo', 1))->count();

        $alcance = $this->esAdmin() ? null : $this->gruposPermitidos()->pluck('idGrupos')->all();
        $filtroCiclo = $ciclo ? ['idCiclos_escolares' => $ciclo->idCiclos_escolares] : [];

        return $this->ok([
            'ciclo' => $ciclo?->only('idCiclos_escolares', 'Nombre'),
            'alumnos' => $alumnos,
            'grupos' => count($idsGrupos),
            'maestros' => $this->esAdmin() ? Maestro::count() : 1,
            'hoy' => $this->reportes->resumen(['periodo' => 'dia'] + $filtroCiclo, $alcance)['totales'],
            'mes' => $this->reportes->resumen(['periodo' => 'mes'] + $filtroCiclo, $alcance)['totales'],
        ]);
    }

    public function index(Request $request)
    {
        return $this->ok($this->calcular($request));
    }

    public function exportar(Request $request)
    {
        $request->validate(['formato' => ['required', Rule::in(['pdf', 'xlsx'])]]);
        $datos = $this->calcular($request);
        $nombre = 'reporte-asistencia-'.$datos['rango']['desde'].'_'.$datos['rango']['hasta'];

        if ($request->input('formato') === 'pdf') {
            return Pdf::loadView('reportes.pdf', ['r' => $datos])->download("$nombre.pdf");
        }

        $hoja = new Spreadsheet;
        $ws = $hoja->getActiveSheet()->setTitle('Reporte');
        $ws->fromArray([
            ['Reporte de asistencia', $datos['rango']['desde'].' a '.$datos['rango']['hasta']],
            ['Presentes', $datos['totales']['presentes']], ['Ausentes', $datos['totales']['ausentes']],
            ['Retardos', $datos['totales']['retardos']], ['Justificadas', $datos['totales']['justificadas']],
            ['% presentes', $datos['totales']['porcentaje_presentes'] ?? 'Sin datos'], [],
            ['Grupo', 'No. lista', 'Alumno', 'Presentes', 'Ausentes', 'Retardos', 'Justificadas', '% presentes', 'Alerta faltas'],
        ]);
        $fila = 9;
        foreach ($datos['alumnos'] as $a) {
            $ws->fromArray([$a['grupo'], $a['numero_lista'], $a['alumno'], $a['presentes'], $a['ausentes'], $a['retardos'],
                $a['justificadas'], $a['porcentaje_presentes'] ?? 'Sin datos', $a['alerta_faltas'] ? 'Sí' : 'No'], null, 'A'.$fila++);
        }

        return response()->streamDownload(function () use ($hoja) {
            (new Xlsx($hoja))->save('php://output');
        }, "$nombre.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function calcular(Request $request): array
    {
        $f = $request->validate([
            'periodo' => ['nullable', Rule::in(ReporteService::PERIODOS)],
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'idGrupos' => ['nullable', 'integer'],
            'idAlumnos' => ['nullable', 'integer'],
            'idCiclos_escolares' => ['nullable', 'integer'],
        ]);

        if (! empty($f['idGrupos'])) {
            $this->autorizarGrupo((int) $f['idGrupos']);
        }

        try {
            return $this->reportes->resumen($f, $this->esAdmin() ? null : $this->gruposPermitidos()->pluck('idGrupos')->all());
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }
    }
}
