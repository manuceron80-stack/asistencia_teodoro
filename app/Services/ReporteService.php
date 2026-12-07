<?php

namespace App\Services;

use App\Models\CicloEscolar;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * RN-24 y RF-19. Calcula reportes de asistencia al vuelo (no se guardan en tablas).
 * Excluye fines de semana y días no laborables; los días sin captura no cuentan como faltas.
 * Porcentaje = Presente / registros válidos × 100 (Retardo y Justificada se muestran aparte).
 */
class ReporteService
{
    public const PERIODOS = ['dia', 'semana', 'quincena', 'mes', 'rango', 'ciclo'];

    /** @param array<int>|null $gruposPermitidos null = sin restricción (administrador) */
    public function resumen(array $f, ?array $gruposPermitidos): array
    {
        [$desde, $hasta] = $this->rango($f);
        $base = fn () => $this->consultaBase($desde, $hasta, $f, $gruposPermitidos);

        $porEstado = $base()->select('e.nombre', DB::raw('count(*) as total'))->groupBy('e.nombre')->pluck('total', 'nombre');
        $totales = $this->totales($porEstado->all());

        $alumnos = $base()
            ->select('al.idAlumnos', 'al.nombre', 'al.ap_paterno', 'al.ap_materno', 'i.numero_lista', 'g.nombre_Grupo',
                ...$this->sumasPorEstado())
            ->groupBy('al.idAlumnos', 'al.nombre', 'al.ap_paterno', 'al.ap_materno', 'i.numero_lista', 'g.nombre_Grupo', 'g.idGrupos')
            ->orderBy('g.idGrupos')->orderBy('i.numero_lista')->get()
            ->map(function ($r) {
                $fila = $this->totales(['Presente' => $r->presentes, 'Ausente' => $r->ausentes, 'Retardo' => $r->retardos, 'Justificada' => $r->justificadas]);

                return [
                    'idAlumnos' => $r->idAlumnos,
                    'alumno' => trim("{$r->ap_paterno} {$r->ap_materno} {$r->nombre}"),
                    'numero_lista' => $r->numero_lista,
                    'grupo' => $r->nombre_Grupo,
                    'alerta_faltas' => (int) $r->ausentes >= config('asistencia.umbral_faltas'),
                ] + $fila;
            })->all();

        $dias = $base()->select('a.fecha', ...$this->sumasPorEstado())->groupBy('a.fecha')->orderBy('a.fecha')->get()
            ->map(fn ($r) => ['fecha' => $r->fecha] + $this->totales(['Presente' => $r->presentes, 'Ausente' => $r->ausentes, 'Retardo' => $r->retardos, 'Justificada' => $r->justificadas]))->all();

        return [
            'rango' => ['desde' => $desde, 'hasta' => $hasta],
            'umbral_faltas' => config('asistencia.umbral_faltas'),
            'totales' => $totales,
            'alumnos' => $alumnos,
            'dias' => $dias,
        ];
    }

    /** @return array{0:string,1:string} */
    public function rango(array $f): array
    {
        $periodo = $f['periodo'] ?? 'mes';
        $fecha = Carbon::parse($f['fecha'] ?? now()->toDateString());

        return match ($periodo) {
            'dia' => [$fecha->toDateString(), $fecha->toDateString()],
            'semana' => [$fecha->copy()->startOfWeek()->toDateString(), $fecha->copy()->endOfWeek()->toDateString()],
            'quincena' => $fecha->day <= 15
                ? [$fecha->copy()->startOfMonth()->toDateString(), $fecha->copy()->day(15)->toDateString()]
                : [$fecha->copy()->day(16)->toDateString(), $fecha->copy()->endOfMonth()->toDateString()],
            'mes' => [$fecha->copy()->startOfMonth()->toDateString(), $fecha->copy()->endOfMonth()->toDateString()],
            'rango' => $this->rangoPersonalizado($f),
            'ciclo' => $this->rangoCiclo($f),
            default => throw new InvalidArgumentException('Periodo no válido.'),
        };
    }

    private function rangoPersonalizado(array $f): array
    {
        if (empty($f['desde']) || empty($f['hasta']) || $f['hasta'] < $f['desde']) {
            throw new InvalidArgumentException('Indique un rango de fechas válido.');
        }

        return [$f['desde'], $f['hasta']];
    }

    private function rangoCiclo(array $f): array
    {
        $ciclo = CicloEscolar::find($f['idCiclos_escolares'] ?? 0);
        if (! $ciclo) {
            throw new InvalidArgumentException('Seleccione un ciclo escolar.');
        }

        return [$ciclo->fecha_inicio->toDateString(), $ciclo->fecha_fin->toDateString()];
    }

    private function consultaBase(string $desde, string $hasta, array $f, ?array $grupos): Builder
    {
        return DB::table('asistencias as a')
            ->join('inscripciones as i', 'i.idInscripciones', '=', 'a.idInscripciones')
            ->join('estado_asistencia as e', 'e.idEstado_asistencia', '=', 'a.idEstado_asistencia')
            ->join('alumnos as al', 'al.idAlumnos', '=', 'i.idAlumnos')
            ->join('grupos as g', 'g.idGrupos', '=', 'i.idGrupos')
            ->whereBetween('a.fecha', [$desde, $hasta])
            ->whereRaw('DAYOFWEEK(a.fecha) NOT IN (1, 7)')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('dias_no_laborables as d')
                ->whereColumn('d.idCiclos_escolares', 'i.idCiclos_escolares')->whereColumn('d.fecha', 'a.fecha'))
            ->when($grupos !== null, fn ($q) => $q->whereIn('i.idGrupos', $grupos ?: [0]))
            ->when(! empty($f['idGrupos']), fn ($q) => $q->where('i.idGrupos', (int) $f['idGrupos']))
            ->when(! empty($f['idAlumnos']), fn ($q) => $q->where('i.idAlumnos', (int) $f['idAlumnos']))
            ->when(! empty($f['idCiclos_escolares']), fn ($q) => $q->where('i.idCiclos_escolares', (int) $f['idCiclos_escolares']));
    }

    private function sumasPorEstado(): array
    {
        return [
            DB::raw("sum(e.nombre = 'Presente') as presentes"),
            DB::raw("sum(e.nombre = 'Ausente') as ausentes"),
            DB::raw("sum(e.nombre = 'Retardo') as retardos"),
            DB::raw("sum(e.nombre = 'Justificada') as justificadas"),
        ];
    }

    private function totales(array $porEstado): array
    {
        $p = (int) ($porEstado['Presente'] ?? 0);
        $a = (int) ($porEstado['Ausente'] ?? 0);
        $r = (int) ($porEstado['Retardo'] ?? 0);
        $j = (int) ($porEstado['Justificada'] ?? 0);
        $validos = $p + $a + $r + $j;

        return [
            'presentes' => $p, 'ausentes' => $a, 'retardos' => $r, 'justificadas' => $j,
            'registros_validos' => $validos,
            'porcentaje_presentes' => $validos > 0 ? round($p / $validos * 100, 1) : null, // null = sin datos
        ];
    }
}
