@extends('layouts.app')

@section('title', 'Historial de asistencias')

@section('content')
    <div class="encabezado-seccion">
        <h1 class="h3 mb-1 text-primary"><i class="bi bi-clock-history me-2"></i>Historial de asistencias</h1>
        <p class="text-muted mb-0">Consulta de registros (solo lectura).</p>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="idGrupos" class="form-select" aria-label="Grupo">
                <option value="">Grupo: todos</option>
                @foreach ($grupos as $v => $t)<option value="{{ $v }}" @selected((string) request('idGrupos') === (string) $v)>{{ $t }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="idCiclos_escolares" class="form-select" aria-label="Ciclo">
                <option value="">Ciclo: todos</option>
                @foreach ($ciclos as $v => $t)<option value="{{ $v }}" @selected((string) request('idCiclos_escolares') === (string) $v)>{{ $t }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="estado" class="form-select" aria-label="Estado">
                <option value="">Estado: todos</option>
                @foreach ($estados as $v => $t)<option value="{{ $v }}" @selected(request('estado') === $v)>{{ $t }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2"><input type="date" name="desde" value="{{ request('desde') }}" class="form-control" aria-label="Desde"></div>
        <div class="col-md-2"><input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control" aria-label="Hasta"></div>
        <div class="col-auto">
            <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Filtrar</button>
            <a href="{{ route('historial.index') }}" class="btn btn-outline-secondary">Limpiar</a>
        </div>
    </form>
    @include('partials.errores')

    <div class="card tarjeta-contenido">
        <div class="card-header d-flex justify-content-between"><span>Registros</span><span class="badge bg-primary">{{ $paginador->total() }} registro(s)</span></div>
        <div class="card-body p-0">
            @if ($paginador->isEmpty())
                <div class="p-4 text-center text-muted">No hay registros que mostrar.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead><tr><th>Fecha</th><th>Grupo</th><th>Alumno</th><th>Estado</th><th>Observación</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($paginador as $a)
                            @php($al = $a->inscripcion->alumno ?? null)
                            <tr>
                                <td>{{ $a->fecha }}</td>
                                <td>{{ $a->inscripcion->grupo->nombre_Grupo ?? '' }}</td>
                                <td>{{ $al ? trim($al->ap_paterno.' '.$al->ap_materno.' '.$al->nombre) : '' }}</td>
                                <td>
                                    @php($e = $a->estado->nombre ?? '')
                                    <span class="badge bg-{{ ['Presente' => 'success', 'Ausente' => 'danger', 'Retardo' => 'warning', 'Justificada' => 'info'][$e] ?? 'secondary' }}">{{ $e }}</span>
                                </td>
                                <td>{{ $a->observacion }}</td>
                                <td>
                                    @if ($e === 'Ausente' && ! $a->justificacion)
                                        <a href="{{ route('justificaciones.create', ['idAsistencias' => $a->idAsistencias]) }}" class="btn btn-outline-primary btn-sm">Justificar</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @if ($paginador->hasPages())<div class="card-footer">{{ $paginador->links() }}</div>@endif
    </div>
@endsection
