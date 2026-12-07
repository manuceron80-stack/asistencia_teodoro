<?php

namespace App\Http\Controllers;

use App\Http\Requests\AsistenciaLoteRequest;
use App\Models\Asistencia;
use App\Models\EstadoAsistencia;
use App\Models\Inscripcion;
use App\Services\CalendarioEscolar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/** RF-10 y RF-11. Pase de lista por lote e historial de asistencias. */
class AsistenciaController extends Controller
{
    public function __construct(private CalendarioEscolar $calendario)
    {
    }

    /** RF-11. Historial filtrable; solo lectura. */
    public function index(Request $request)
    {
        $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ]);

        $consulta = $this->asistenciasPermitidas()
            ->with(['estado', 'justificacion', 'inscripcion.alumno:idAlumnos,nombre,ap_paterno,ap_materno', 'inscripcion.grupo:idGrupos,nombre_Grupo'])
            ->when($request->filled('idAlumnos'), fn ($q) => $q->whereHas('inscripcion', fn ($i) => $i->where('idAlumnos', $request->integer('idAlumnos'))))
            ->when($request->filled('idGrupos'), fn ($q) => $q->whereHas('inscripcion', fn ($i) => $i->where('idGrupos', $request->integer('idGrupos'))))
            ->when($request->filled('idCiclos_escolares'), fn ($q) => $q->whereHas('inscripcion', fn ($i) => $i->where('idCiclos_escolares', $request->integer('idCiclos_escolares'))))
            ->when($request->filled('estado'), fn ($q) => $q->whereHas('estado', fn ($e) => $e->where('nombre', $request->input('estado'))))
            ->when($request->filled('desde'), fn ($q) => $q->where('fecha', '>=', $request->input('desde')))
            ->when($request->filled('hasta'), fn ($q) => $q->where('fecha', '<=', $request->input('hasta')))
            ->orderByDesc('fecha')->orderByDesc('idAsistencias');

        return $this->listar($consulta, $request);
    }

    /** Lista del grupo para una fecha, con la asistencia ya capturada (si existe) y si la fecha está bloqueada. */
    public function pase(Request $request)
    {
        $datos = $request->validate([
            'idGrupos' => ['required', 'integer', 'exists:grupos,idGrupos'],
            'fecha' => ['required', 'date_format:Y-m-d'],
        ]);
        $grupo = $this->autorizarGrupo($datos['idGrupos'])->load(['ciclo', 'grado', 'aula', 'turno']);
        $fecha = Carbon::createFromFormat('Y-m-d', $datos['fecha'])->startOfDay();

        $inscripciones = Inscripcion::where('idGrupos', $grupo->idGrupos)
            ->with(['alumno:idAlumnos,nombre,ap_paterno,ap_materno,activo',
                'asistencias' => fn ($q) => $q->where('fecha', $datos['fecha'])->with('estado', 'justificacion')])
            ->orderBy('numero_lista')->get();

        $items = $inscripciones->map(function (Inscripcion $i) use ($datos) {
            $a = $i->asistencias->first();

            return [
                'idInscripciones' => $i->idInscripciones,
                'numero_lista' => $i->numero_lista,
                'fecha_inscripcion' => $i->fecha_inscripcion->toDateString(),
                'alumno' => $i->alumno,
                'asistencia' => $a ? [
                    'idAsistencias' => $a->idAsistencias,
                    'estado' => $a->estado->nombre,
                    'observacion' => $a->observacion,
                    'tiene_justificacion' => (bool) $a->justificacion,
                ] : null,
                'captura_permitida' => $i->alumno->activo && $datos['fecha'] >= $i->fecha_inscripcion->toDateString(),
            ];
        });

        return $this->ok([
            'grupo' => $grupo,
            'fecha' => $datos['fecha'],
            'bloqueo' => $this->calendario->motivoBloqueo($grupo->ciclo, $fecha),
            'items' => $items,
        ]);
    }

    /**
     * RF-10. Guarda todo el lote en una transacción: crea o actualiza por (inscripción, fecha).
     * Toda validación ocurre en el servidor aunque la interfaz ya la haga.
     */
    public function guardarLote(AsistenciaLoteRequest $request)
    {
        $datos = $request->validated();
        $grupo = $this->autorizarGrupo($datos['idGrupos'])->load('ciclo');
        $fecha = Carbon::createFromFormat('Y-m-d', $datos['fecha'])->startOfDay();

        if ($motivo = $this->calendario->motivoBloqueo($grupo->ciclo, $fecha)) {
            return $this->error($motivo, 422, ['fecha' => [$motivo]]);
        }

        $confirmar = (bool) ($datos['confirmar_cambio_justificada'] ?? false);
        $ids = collect($datos['registros'])->pluck('idInscripciones')->all();

        return DB::transaction(function () use ($datos, $grupo, $ids, $confirmar) {
            $inscripciones = Inscripcion::with('alumno:idAlumnos,activo')
                ->where('idGrupos', $grupo->idGrupos)->whereIn('idInscripciones', $ids)->lockForUpdate()->get()->keyBy('idInscripciones');
            $existentes = Asistencia::with('justificacion')->where('fecha', $datos['fecha'])
                ->whereIn('idInscripciones', $ids)->get()->keyBy('idInscripciones');
            $estados = EstadoAsistencia::pluck('idEstado_asistencia', 'nombre');
            $idJustificada = $estados['Justificada'] ?? null;

            $errores = [];
            $conflictos = [];
            foreach ($datos['registros'] as $n => $r) {
                $insc = $inscripciones[$r['idInscripciones']] ?? null;
                if (! $insc) {
                    $errores["registros.$n.idInscripciones"] = ['La inscripción no pertenece al grupo.'];
                } elseif (! $insc->alumno->activo) {
                    $errores["registros.$n.idInscripciones"] = ['El alumno está inactivo; no se captura asistencia nueva.'];
                } elseif ($datos['fecha'] < $insc->fecha_inscripcion->toDateString()) {
                    $errores["registros.$n.fecha"] = ['La fecha es anterior a la inscripción del alumno.'];
                } elseif (! isset($estados[$r['estado']])) {
                    $errores["registros.$n.estado"] = ['Estado no existe en el catálogo.'];
                } elseif (($existentes[$r['idInscripciones']]->idEstado_asistencia ?? null) === $idJustificada) {
                    $conflictos[] = $r['idInscripciones'];
                }
            }
            if ($errores) {
                return $this->error('Datos no válidos', 422, $errores);
            }
            if ($conflictos && ! $confirmar) {
                return $this->error('Hay asistencias justificadas que cambiarían de estado; se eliminaría su justificación. Confirme la operación explícitamente.',
                    409, ['requiere_confirmacion' => $conflictos]);
            }

            $creados = $actualizados = 0;
            foreach ($datos['registros'] as $r) {
                $actual = $existentes[$r['idInscripciones']] ?? null;
                $nuevo = [
                    'idEstado_asistencia' => $estados[$r['estado']],
                    'observacion' => $r['observacion'] ?? null,
                    'hora_registro' => now()->format('H:i:s'),
                ];

                if ($actual) {
                    if ($actual->idEstado_asistencia === $idJustificada && $actual->justificacion) {
                        Log::info('Justificación eliminada por corrección de asistencia', [
                            'idAsistencias' => $actual->idAsistencias, 'usuario' => $this->usuario()->idUsuarios, 'nuevo_estado' => $r['estado']]);
                        if ($actual->justificacion->getRawOriginal('Documento')) {
                            Storage::disk('local')->delete($actual->justificacion->getRawOriginal('Documento'));
                        }
                        $actual->justificacion->delete();
                    }
                    $actual->update($nuevo);
                    $actualizados++;
                } else {
                    Asistencia::create($nuevo + ['idInscripciones' => $r['idInscripciones'], 'fecha' => $datos['fecha']]);
                    $creados++;
                }
            }

            return $this->ok(['creados' => $creados, 'actualizados' => $actualizados], 'Asistencia guardada');
        });
    }
}
