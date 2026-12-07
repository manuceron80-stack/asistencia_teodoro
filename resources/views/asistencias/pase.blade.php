@extends('layouts.app')

@section('title', 'Pase de lista')

@section('content')
    <div class="encabezado-seccion">
        <h1 class="h3 mb-1 text-primary"><i class="bi bi-ui-checks me-2"></i>Pase de lista</h1>
        <p class="text-muted mb-0">Registre la asistencia diaria del grupo. Se guarda todo en una sola transacción.</p>
    </div>

    <form method="GET" action="{{ route('asistencias.pase') }}" class="row g-2 mb-3">
        <div class="col-md-5">
            <select name="idGrupos" class="form-select" aria-label="Grupo" required>
                <option value="">Seleccione un grupo...</option>
                @foreach ($grupos as $v => $t)<option value="{{ $v }}" @selected((string) $idGrupos === (string) $v)>{{ $t }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3"><input type="date" name="fecha" value="{{ $fecha }}" class="form-control" aria-label="Fecha"></div>
        <div class="col-auto"><button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Cargar lista</button></div>
    </form>

    @if ($pase)
        @php
            $bloqueada = ! empty($pase->bloqueo);
        @endphp
        <div class="card tarjeta-contenido">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Grupo {{ $pase->grupo->nombre_Grupo }} · {{ $pase->fecha }}</span>
                <span class="badge bg-primary">{{ count($pase->items) }} alumno(s)</span>
            </div>
            <div class="card-body">
                @if ($bloqueada)
                    <div class="alert alert-warning"><i class="bi bi-calendar-x me-2"></i>No se puede pasar lista: {{ $pase->bloqueo }}</div>
                @endif
                <div id="mensaje-pase" class="alert d-none" role="alert"></div>

                @if (! $bloqueada)
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <button type="button" class="btn btn-outline-success btn-sm" data-marcar-todos="Presente">Marcar todos Presente</button>
                        <button type="button" class="btn btn-outline-danger btn-sm" data-marcar-todos="Ausente">Marcar todos Ausente</button>
                        <button type="button" class="btn btn-outline-warning btn-sm" data-marcar-todos="Retardo">Marcar todos Retardo</button>
                    </div>
                @endif

                <form id="form-pase" data-url="{{ route('asistencias.lote') }}" data-grupo="{{ $pase->grupo->idGrupos }}" data-fecha="{{ $pase->fecha }}">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead><tr><th>No.</th><th>Alumno</th><th>Estado</th><th>Observación</th><th></th></tr></thead>
                            <tbody>
                            @forelse ($pase->items as $it)
                                @php
                                    $estado = $it->asistencia->estado ?? null;
                                    $permitida = $it->captura_permitida && ! $bloqueada;
                                    $just = $estado === 'Justificada';
                                @endphp
                                <tr class="fila-pase {{ $permitida ? '' : 'fila-bloqueada' }}" data-inscripcion="{{ $it->idInscripciones }}">
                                    <td>{{ $it->numero_lista }}</td>
                                    <td>{{ trim($it->alumno->ap_paterno.' '.$it->alumno->ap_materno.' '.$it->alumno->nombre) }}
                                        @unless ($it->captura_permitida)<span class="badge bg-secondary">No aplica</span>@endunless</td>
                                    <td>
                                        @foreach (['Presente' => 'success', 'Ausente' => 'danger', 'Retardo' => 'warning'] as $e => $color)
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="estado-{{ $it->idInscripciones }}"
                                                       id="e-{{ $it->idInscripciones }}-{{ $e }}" value="{{ $e }}"
                                                       @checked($estado === $e) @disabled(! $permitida)>
                                                <label class="form-check-label text-{{ $color }}" for="e-{{ $it->idInscripciones }}-{{ $e }}">{{ $e }}</label>
                                            </div>
                                        @endforeach
                                        @if ($just)<span class="badge bg-info">Justificada</span>@endif
                                    </td>
                                    <td><input type="text" class="form-control form-control-sm" data-formato="texto" maxlength="255" value="{{ $it->asistencia->observacion ?? '' }}" @disabled(! $permitida) aria-label="Observación"></td>
                                    <td>
                                        @if ($estado === 'Ausente' && ! ($it->asistencia->tiene_justificacion ?? false))
                                            <a href="{{ route('justificaciones.create', ['idAsistencias' => $it->asistencia->idAsistencias]) }}" class="btn btn-outline-primary btn-sm">Justificar</a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">El grupo no tiene alumnos inscritos.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if (! $bloqueada && count($pase->items))
                        <button type="submit" id="btn-guardar-pase" class="btn btn-success"><i class="bi bi-save me-1"></i>Guardar asistencia</button>
                    @endif
                </form>
            </div>
        </div>
    @else
        <div class="alert alert-info">Seleccione un grupo y una fecha para cargar la lista.</div>
    @endif
@endsection
