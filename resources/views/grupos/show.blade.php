@extends('layouts.app')

@section('title', 'Lista del grupo')

@section('content')
    <div class="encabezado-seccion d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h3 mb-1 text-primary"><i class="bi bi-list-ul me-2"></i>Grupo {{ $grupo->nombre_Grupo }}</h1>
            <p class="text-muted mb-0">{{ $grupo->ciclo->Nombre ?? '' }} · {{ $grupo->grado->Numero ?? '' }}.° · {{ $grupo->turno->nombre ?? '' }} · Aula {{ $grupo->aula->nombre ?? '' }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('asistencias.pase', ['idGrupos' => $grupo->idGrupos]) }}" class="btn btn-success"><i class="bi bi-ui-checks me-1"></i>Pase de lista</a>
            <a href="{{ route('grupos.index') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Regresar</a>
        </div>
    </div>
    <div class="card tarjeta-contenido">
        <div class="card-header">Alumnos inscritos ({{ count($inscripciones) }})</div>
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead><tr><th>No.</th><th>Alumno</th><th>CURP</th><th>Fecha de inscripción</th></tr></thead>
                <tbody>
                @forelse ($inscripciones as $i)
                    <tr>
                        <td>{{ $i->numero_lista }}</td>
                        <td>{{ trim(($i->alumno->ap_paterno ?? '').' '.($i->alumno->ap_materno ?? '').' '.($i->alumno->nombre ?? '')) }}</td>
                        <td>{{ $i->alumno->CURP ?? '' }}</td>
                        <td>{{ $i->fecha_inscripcion ?? '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">Sin alumnos inscritos.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
