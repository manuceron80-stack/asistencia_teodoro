@extends('layouts.app')

@section('title', 'Inicio')

@section('content')
    @php($admin = auth()->user()->esAdministrador())
    <div class="encabezado-seccion">
        <h1 class="h3 mb-1 text-primary"><i class="bi bi-house-door-fill me-2"></i>Panel de inicio</h1>
        <p class="text-muted mb-0">
            Ciclo escolar activo: <strong>{{ $d->ciclo->Nombre ?? 'sin ciclo activo' }}</strong>
            · {{ $admin ? 'Administrador' : 'Maestro' }}
        </p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="tarjeta-estadistica p-3 h-100">
                <div class="text-muted">Alumnos</div>
                <div class="numero-estadistica">{{ $d->alumnos }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="tarjeta-estadistica p-3 h-100">
                <div class="text-muted">Grupos</div>
                <div class="numero-estadistica">{{ $d->grupos }}</div>
            </div>
        </div>
        @if ($admin)
            <div class="col-6 col-lg-3">
                <div class="tarjeta-estadistica p-3 h-100">
                    <div class="text-muted">Maestros</div>
                    <div class="numero-estadistica">{{ $d->maestros }}</div>
                </div>
            </div>
        @endif
        <div class="col-6 col-lg-3">
            <div class="tarjeta-estadistica p-3 h-100">
                <div class="text-muted">% asistencia del mes</div>
                <div class="numero-estadistica">{{ isset($d->mes->porcentaje_presentes) ? $d->mes->porcentaje_presentes.'%' : 'Sin datos' }}</div>
            </div>
        </div>
    </div>

    @foreach (['hoy' => 'Hoy', 'mes' => 'Mes en curso'] as $clave => $titulo)
        <h2 class="h5 text-primary">{{ $titulo }}</h2>
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><div class="tarjeta-estadistica estado-presente p-3"><div class="text-muted">Presentes</div><div class="numero-estadistica">{{ $d->$clave->presentes }}</div></div></div>
            <div class="col-6 col-md-3"><div class="tarjeta-estadistica estado-ausente p-3"><div class="text-muted">Ausentes</div><div class="numero-estadistica">{{ $d->$clave->ausentes }}</div></div></div>
            <div class="col-6 col-md-3"><div class="tarjeta-estadistica estado-retardo p-3"><div class="text-muted">Retardos</div><div class="numero-estadistica">{{ $d->$clave->retardos }}</div></div></div>
            <div class="col-6 col-md-3"><div class="tarjeta-estadistica p-3"><div class="text-muted">Justificadas</div><div class="numero-estadistica">{{ $d->$clave->justificadas }}</div></div></div>
        </div>
    @endforeach

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('asistencias.pase') }}" class="btn btn-success"><i class="bi bi-ui-checks me-1"></i>Pase de lista</a>
        <a href="{{ route('justificaciones.create') }}" class="btn btn-outline-primary"><i class="bi bi-file-earmark-plus me-1"></i>Nueva justificación</a>
        <a href="{{ route('reportes.index') }}" class="btn btn-outline-primary"><i class="bi bi-bar-chart-line me-1"></i>Reportes</a>
    </div>
@endsection
