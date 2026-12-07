<?php

namespace App\Http\Controllers;

use App\Http\Requests\JustificacionRequest;
use App\Models\EstadoAsistencia;
use App\Models\Justificacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * RF-12 y RF-13. Justificar una ausencia cambia su estado a Justificada en la misma transacción (RN-23).
 * Los comprobantes se guardan en el disco privado y se descargan solo con autorización.
 */
class JustificacionController extends Controller
{
    private function consulta()
    {
        return Justificacion::query()->whereIn('idAsistencias', $this->asistenciasPermitidas()->select('idAsistencias'))
            ->with(['motivoCatalogo', 'asistencia.inscripcion.alumno:idAlumnos,nombre,ap_paterno,ap_materno', 'asistencia.estado']);
    }

    public function index(Request $request)
    {
        $consulta = $this->consulta()
            ->when($request->filled('idMotivos_justificacion'), fn ($q) => $q->where('idMotivos_justificacion', $request->integer('idMotivos_justificacion')))
            ->when($request->filled('idGrupos'), fn ($q) => $q->whereHas('asistencia.inscripcion', fn ($i) => $i->where('idGrupos', $request->integer('idGrupos'))))
            ->when($request->filled('idAlumnos'), fn ($q) => $q->whereHas('asistencia.inscripcion', fn ($i) => $i->where('idAlumnos', $request->integer('idAlumnos'))))
            ->when($request->filled('desde'), fn ($q) => $q->whereHas('asistencia', fn ($a) => $a->where('fecha', '>=', $request->input('desde'))))
            ->when($request->filled('hasta'), fn ($q) => $q->whereHas('asistencia', fn ($a) => $a->where('fecha', '<=', $request->input('hasta'))))
            ->orderByDesc('idJustificaciones');

        return $this->listar($consulta, $request);
    }

    public function show(int $id)
    {
        return $this->ok($this->consulta()->findOrFail($id));
    }

    public function store(JustificacionRequest $request)
    {
        $datos = $request->validated();

        // El 404 evita revelar asistencias de grupos ajenos; 403 si existe pero no es del maestro.
        $asistencia = \App\Models\Asistencia::with('estado', 'inscripcion')->findOrFail($datos['idAsistencias']);
        $this->autorizarGrupo($asistencia->inscripcion->idGrupos);

        $archivo = null;
        try {
            $respuesta = DB::transaction(function () use ($datos, $asistencia, $request, &$archivo) {
                $asistencia = \App\Models\Asistencia::lockForUpdate()->with('estado')->find($asistencia->idAsistencias);

                if (Justificacion::where('idAsistencias', $asistencia->idAsistencias)->exists()) {
                    return $this->error('Esta asistencia ya tiene una justificación.', 409);
                }
                if ($asistencia->estado->nombre !== 'Ausente') {
                    return $this->error('Solo se pueden justificar ausencias.', 422, ['idAsistencias' => ['La asistencia no es una ausencia.']]);
                }
                if ($request->hasFile('documento')) {
                    $archivo = $request->file('documento')->store('justificaciones', 'local');
                }

                $justificacion = Justificacion::create([
                    'idAsistencias' => $asistencia->idAsistencias,
                    'idMotivos_justificacion' => $datos['idMotivos_justificacion'],
                    'motivo' => $datos['motivo'],
                    'fecha_registro' => now()->toDateString(),
                    'Documento' => $archivo,
                ]);
                $asistencia->update(['idEstado_asistencia' => EstadoAsistencia::idPorNombre('Justificada')]);

                return $this->creado($justificacion->refresh()->load('motivoCatalogo'), 'Justificación registrada');
            });
        } catch (\Throwable $e) {
            if ($archivo) {
                Storage::disk('local')->delete($archivo);
            }
            throw $e;
        }

        if ($respuesta->getStatusCode() >= 400 && $archivo) {
            Storage::disk('local')->delete($archivo);
        }

        return $respuesta;
    }

    /** RF-13. Corrige motivo, detalle o comprobante sin crear otra justificación. */
    public function update(JustificacionRequest $request, int $id)
    {
        $datos = $request->validated();
        $justificacion = $this->consulta()->findOrFail($id);
        $this->autorizarGrupo($justificacion->asistencia->inscripcion->idGrupos);
        $anterior = $justificacion->getRawOriginal('Documento');
        $nuevo = $anterior;

        if ($request->hasFile('documento')) {
            $nuevo = $request->file('documento')->store('justificaciones', 'local');
        } elseif ($request->boolean('quitar_documento')) {
            $nuevo = null;
        }

        $justificacion->update([
            'idMotivos_justificacion' => $datos['idMotivos_justificacion'],
            'motivo' => $datos['motivo'],
            'Documento' => $nuevo,
        ]);
        if ($anterior && $anterior !== $nuevo) {
            Storage::disk('local')->delete($anterior);
        }

        return $this->ok($justificacion->refresh()->load('motivoCatalogo'), 'Justificación actualizada');
    }

    /** Descarga autorizada del comprobante (nunca se expone públicamente). */
    public function documento(int $id)
    {
        $justificacion = $this->consulta()->findOrFail($id);
        $ruta = $justificacion->getRawOriginal('Documento');
        abort_unless($ruta && Storage::disk('local')->exists($ruta), 404, 'Sin comprobante.');

        return Storage::disk('local')->download($ruta, 'comprobante-'.$id.'.'.pathinfo($ruta, PATHINFO_EXTENSION));
    }
}
