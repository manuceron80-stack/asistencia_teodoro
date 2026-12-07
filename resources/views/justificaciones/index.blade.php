@extends('layouts.app')

@section('title', 'Justificaciones')

@section('content')
    <div class="encabezado-seccion d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h3 mb-1 text-primary"><i class="bi bi-file-earmark-text me-2"></i>Justificaciones</h1>
            <p class="text-muted mb-0">Justificantes de inasistencia con comprobante privado.</p>
        </div>
        <a href="{{ route('justificaciones.create') }}" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Nueva justificación</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="idMotivos_justificacion" class="form-select" aria-label="Motivo">
                <option value="">Motivo: todos</option>
                @foreach ($motivos as $v => $t)<option value="{{ $v }}" @selected((string) request('idMotivos_justificacion') === (string) $v)>{{ $t }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2"><input type="date" name="desde" value="{{ request('desde') }}" class="form-control" aria-label="Desde"></div>
        <div class="col-md-2"><input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control" aria-label="Hasta"></div>
        <div class="col-auto">
            <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Filtrar</button>
            <a href="{{ route('justificaciones.index') }}" class="btn btn-outline-secondary">Limpiar</a>
        </div>
    </form>

    <div class="card tarjeta-contenido">
        <div class="card-header d-flex justify-content-between"><span>Justificaciones</span><span class="badge bg-primary">{{ $paginador->total() }} registro(s)</span></div>
        <div class="card-body p-0">
            @if ($paginador->isEmpty())
                <div class="p-4 text-center text-muted">No hay justificaciones que mostrar.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead><tr><th>Fecha de falta</th><th>Alumno</th><th>Motivo</th><th>Descripción</th><th>Comprobante</th><th class="text-end">Acciones</th></tr></thead>
                        <tbody>
                        @foreach ($paginador as $j)
                            @php($al = $j->asistencia->inscripcion->alumno ?? null)
                            <tr>
                                <td>{{ $j->asistencia->fecha ?? '' }}</td>
                                <td>{{ $al ? trim($al->ap_paterno.' '.$al->ap_materno.' '.$al->nombre) : '' }}</td>
                                <td>{{ $j->motivo_catalogo->nombre ?? '' }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($j->motivo, 60) }}</td>
                                <td>
                                    @if ($j->tiene_documento)
                                        <a href="{{ route('justificaciones.documento', $j->idJustificaciones) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-download me-1"></i>Descargar</a>
                                    @else
                                        <span class="text-muted">Sin comprobante</span>
                                    @endif
                                </td>
                                <td class="text-end"><a href="{{ route('justificaciones.edit', $j->idJustificaciones) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square me-1"></i>Editar</a></td>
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
