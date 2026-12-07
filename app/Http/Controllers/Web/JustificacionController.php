<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\AsistenciaController as AsistenciaNegocio;
use App\Http\Controllers\JustificacionController as JustificacionNegocio;
use App\Http\Controllers\MotivoJustificacionController as MotivoNegocio;

/** RF-12 y RF-13. Justificaciones con comprobante privado (descarga autorizada). */
class JustificacionController extends WebController
{
    private function motivos(): array
    {
        return $this->opciones(MotivoNegocio::class, 'idMotivos_justificacion', fn ($m) => $m->nombre);
    }

    public function index()
    {
        return view('justificaciones.index', [
            'paginador' => $this->lista(JustificacionNegocio::class, request()->query()),
            'motivos' => $this->motivos(),
        ]);
    }

    /** Ausencias del usuario todavía sin justificar (el servidor vuelve a validar al guardar). */
    public function create()
    {
        $ausencias = collect($this->todos(AsistenciaNegocio::class, ['estado' => 'Ausente']))
            ->filter(fn ($a) => ! $a->justificacion)
            ->mapWithKeys(fn ($a) => [$a->idAsistencias => $a->fecha.' · '.$this->nombreCompleto($a->inscripcion->alumno ?? null).' · '.($a->inscripcion->grupo->nombre_Grupo ?? '')])
            ->all();

        return view('justificaciones.create', ['ausencias' => $ausencias, 'motivos' => $this->motivos(), 'seleccion' => request('idAsistencias')]);
    }

    public function store()
    {
        return $this->resultado($this->llamar(JustificacionNegocio::class, 'store', mismaPeticion: true), route('justificaciones.index'));
    }

    public function edit(int $id)
    {
        $registro = $this->datos($this->llamar(JustificacionNegocio::class, 'show', params: ['id' => $id]));

        return view('justificaciones.edit', ['registro' => $registro, 'motivos' => $this->motivos()]);
    }

    public function update(int $id)
    {
        return $this->resultado($this->llamar(JustificacionNegocio::class, 'update', params: ['id' => $id], mismaPeticion: true), route('justificaciones.index'));
    }

    public function documento(int $id)
    {
        return $this->llamar(JustificacionNegocio::class, 'documento', params: ['id' => $id], mismaPeticion: true);
    }
}
