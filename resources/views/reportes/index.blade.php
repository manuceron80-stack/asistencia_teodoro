@extends('layouts.app')

@section('title', 'Reportes')

@section('content')
    <div class="encabezado-seccion">
        <h1 class="h3 mb-1 text-primary"><i class="bi bi-bar-chart-line me-2"></i>Reportes de asistencia</h1>
        <p class="text-muted mb-0">Se excluyen fines de semana y días no laborables.</p>
    </div>

    <form method="GET" action="{{ route('reportes.index') }}" class="card tarjeta-contenido mb-3">
        <div class="card-body row g-2">
            <div class="col-md-2">
                <label class="form-label" for="periodo">Periodo</label>
                <select id="periodo" name="periodo" class="form-select">
                    @foreach ($periodos as $v => $t)<option value="{{ $v }}" @selected(request('periodo', 'mes') === $v)>{{ $t }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2"><label class="form-label" for="fecha">Fecha base</label><input type="date" id="fecha" name="fecha" value="{{ request('fecha') }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label" for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ request('desde') }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label" for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ request('hasta') }}" class="form-control"></div>
            <div class="col-md-2">
                <label class="form-label" for="idGrupos">Grupo</label>
                <select id="idGrupos" name="idGrupos" class="form-select"><option value="">Todos</option>
                    @foreach ($grupos as $v => $t)<option value="{{ $v }}" @selected((string) request('idGrupos') === (string) $v)>{{ $t }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="idCiclos_escolares">Ciclo</label>
                <select id="idCiclos_escolares" name="idCiclos_escolares" class="form-select"><option value="">Todos</option>
                    @foreach ($ciclos as $v => $t)<option value="{{ $v }}" @selected((string) request('idCiclos_escolares') === (string) $v)>{{ $t }}</option>@endforeach
                </select>
            </div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Generar</button>
                <a href="{{ route('reportes.index') }}" class="btn btn-outline-secondary">Limpiar</a>
            </div>
        </div>
    </form>
    @include('partials.errores')

    @if ($error)
        <div class="alert alert-warning">{{ $error }}</div>
    @elseif ($r)
        @php($t = $r->totales)
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div class="text-muted">Periodo: <strong>{{ $r->rango->desde }}</strong> a <strong>{{ $r->rango->hasta }}</strong></div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-danger btn-sm" href="{{ route('reportes.exportar', request()->query() + ['formato' => 'pdf']) }}"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
                <a class="btn btn-outline-success btn-sm" href="{{ route('reportes.exportar', request()->query() + ['formato' => 'xlsx']) }}"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-2"><div class="tarjeta-estadistica estado-presente p-3"><div class="text-muted">Presentes</div><div class="numero-estadistica">{{ $t->presentes }}</div></div></div>
            <div class="col-6 col-md-2"><div class="tarjeta-estadistica estado-ausente p-3"><div class="text-muted">Ausentes</div><div class="numero-estadistica">{{ $t->ausentes }}</div></div></div>
            <div class="col-6 col-md-2"><div class="tarjeta-estadistica estado-retardo p-3"><div class="text-muted">Retardos</div><div class="numero-estadistica">{{ $t->retardos }}</div></div></div>
            <div class="col-6 col-md-3"><div class="tarjeta-estadistica p-3"><div class="text-muted">Justificadas</div><div class="numero-estadistica">{{ $t->justificadas }}</div></div></div>
            <div class="col-12 col-md-3"><div class="tarjeta-estadistica p-3"><div class="text-muted">% presentes</div><div class="numero-estadistica">{{ $t->porcentaje_presentes === null ? 'Sin datos' : $t->porcentaje_presentes.'%' }}</div></div></div>
        </div>

        <div class="card tarjeta-contenido mb-4">
            <div class="card-header">Por alumno</div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Grupo</th><th>No.</th><th>Alumno</th><th>Pres.</th><th>Aus.</th><th>Ret.</th><th>Just.</th><th>% pres.</th></tr></thead>
                    <tbody>
                    @forelse ($r->alumnos as $a)
                        <tr class="{{ $a->alerta_faltas ? 'table-danger' : '' }}">
                            <td>{{ $a->grupo }}</td><td>{{ $a->numero_lista }}</td><td>{{ $a->alumno }}</td>
                            <td>{{ $a->presentes }}</td><td>{{ $a->ausentes }}</td><td>{{ $a->retardos }}</td><td>{{ $a->justificadas }}</td>
                            <td>{{ $a->porcentaje_presentes === null ? 'Sin datos' : $a->porcentaje_presentes.'%' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">Sin datos en el periodo.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer small text-muted">Filas en rojo: {{ $r->umbral_faltas }} o más ausencias sin justificar.</div>
        </div>

        <div class="card tarjeta-contenido">
            <div class="card-header">Por día</div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Fecha</th><th>Pres.</th><th>Aus.</th><th>Ret.</th><th>Just.</th><th>% pres.</th></tr></thead>
                    <tbody>
                    @forelse ($r->dias as $d)
                        <tr><td>{{ $d->fecha }}</td><td>{{ $d->presentes }}</td><td>{{ $d->ausentes }}</td><td>{{ $d->retardos }}</td><td>{{ $d->justificadas }}</td>
                            <td>{{ $d->porcentaje_presentes === null ? 'Sin datos' : $d->porcentaje_presentes.'%' }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Sin datos en el periodo.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
