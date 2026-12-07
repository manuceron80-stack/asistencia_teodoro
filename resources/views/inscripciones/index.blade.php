@extends('layouts.app')

@section('title', 'Inscripciones')

@section('content')
    <div class="encabezado-seccion d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h3 mb-1 text-primary"><i class="bi bi-person-plus me-2"></i>Inscripciones</h1>
            <p class="text-muted mb-0">Alumnos inscritos por grupo y ciclo escolar.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Regresar al inicio</a>
            <a href="{{ route('inscripciones.create') }}" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Nueva inscripción</a>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3"><input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Alumno o CURP"></div>
        <div class="col-md-3">
            <select name="idGrupos" class="form-select" aria-label="Grupo">
                <option value="">Grupo: todos</option>
                @foreach ($grupos as $v => $t)<option value="{{ $v }}" @selected((string) request('idGrupos') === (string) $v)>{{ $t }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="idCiclos_escolares" class="form-select" aria-label="Ciclo">
                <option value="">Ciclo: todos</option>
                @foreach ($ciclos as $v => $t)<option value="{{ $v }}" @selected((string) request('idCiclos_escolares') === (string) $v)>{{ $t }}</option>@endforeach
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Filtrar</button>
            <a href="{{ route('inscripciones.index') }}" class="btn btn-outline-secondary">Limpiar</a>
        </div>
    </form>

    <div class="card tarjeta-contenido">
        <div class="card-header d-flex justify-content-between"><span>Inscripciones</span><span class="badge bg-primary">{{ $paginador->total() }} registro(s)</span></div>
        <div class="card-body p-0">
            @if ($paginador->isEmpty())
                <div class="p-4 text-center text-muted">No hay inscripciones que mostrar.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead><tr><th>No. lista</th><th>Alumno</th><th>CURP</th><th>Grupo</th><th>Ciclo</th><th>Fecha</th><th class="text-end">Acciones</th></tr></thead>
                        <tbody>
                        @foreach ($paginador as $i)
                            <tr>
                                <td>{{ $i->numero_lista }}</td>
                                <td>{{ trim(($i->alumno->ap_paterno ?? '').' '.($i->alumno->ap_materno ?? '').' '.($i->alumno->nombre ?? '')) }}</td>
                                <td>{{ $i->alumno->CURP ?? '' }}</td>
                                <td>{{ $i->grupo->nombre_Grupo ?? '' }}</td>
                                <td>{{ $i->ciclo->Nombre ?? '' }}</td>
                                <td>{{ $i->fecha_inscripcion }}</td>
                                <td class="text-end acciones-tabla">
                                    <a href="{{ route('inscripciones.edit', $i->idInscripciones) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square me-1"></i>Editar</a>
                                    <form action="{{ route('inscripciones.destroy', $i->idInscripciones) }}" method="POST" class="d-inline" data-confirm="¿Está seguro de eliminar esta inscripción?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash me-1"></i>Eliminar</button>
                                    </form>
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
