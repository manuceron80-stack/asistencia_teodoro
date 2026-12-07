@extends('layouts.app')

@section('title', 'Nueva inscripción')

@section('content')
    <div class="encabezado-seccion d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h3 mb-1 text-primary"><i class="bi bi-person-plus me-2"></i>Registrar inscripción</h1>
            <p class="text-muted mb-0">Se valida capacidad del aula, ciclo y número de lista.</p>
        </div>
        <a href="{{ route('inscripciones.index') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Regresar</a>
    </div>

    <div class="card tarjeta-contenido">
        <div class="card-header">Datos de la inscripción</div>
        <div class="card-body">
            @include('partials.errores')
            <form action="{{ route('inscripciones.store') }}" method="POST" novalidate>
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="idAlumnos" class="form-label">Alumno <span class="text-danger">*</span></label>
                        <select id="idAlumnos" name="idAlumnos" class="form-select @error('idAlumnos') is-invalid @enderror">
                            <option value="">Seleccione...</option>
                            @foreach ($alumnos as $v => $t)<option value="{{ $v }}" @selected((string) old('idAlumnos') === (string) $v)>{{ $t }}</option>@endforeach
                        </select>
                        @error('idAlumnos')<div class="invalid-feedback">{{ $message }}</div>@enderror
<div class="form-text">Obligatorio. Elija un alumno activo; no puede estar ya inscrito en el ciclo.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="idGrupos" class="form-label">Grupo <span class="text-danger">*</span></label>
                        <select id="idGrupos" name="idGrupos" class="form-select @error('idGrupos') is-invalid @enderror">
                            <option value="">Seleccione...</option>
                            @foreach ($grupos as $v => $t)<option value="{{ $v }}" @selected((string) old('idGrupos') === (string) $v)>{{ $t }}</option>@endforeach
                        </select>
                        @error('idGrupos')<div class="invalid-feedback">{{ $message }}</div>@enderror
<div class="form-text">Obligatorio. El grupo no debe superar la capacidad del aula.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="fecha_inscripcion" class="form-label">Fecha de inscripción <span class="text-danger">*</span></label>
                        <input type="date" id="fecha_inscripcion" name="fecha_inscripcion" value="{{ old('fecha_inscripcion', now()->toDateString()) }}" class="form-control @error('fecha_inscripcion') is-invalid @enderror">
                        @error('fecha_inscripcion')<div class="invalid-feedback">{{ $message }}</div>@enderror
<div class="form-text">Obligatorio. Fecha válida (AAAA-MM-DD).</div>
                    </div>
                    <div class="col-md-6">
                        <label for="numero_lista" class="form-label">Número de lista</label>
                        <input type="number" id="numero_lista" name="numero_lista" min="1" max="200" value="{{ old('numero_lista') }}" class="form-control @error('numero_lista') is-invalid @enderror">
                        <div class="form-text">Déjelo vacío para asignar el siguiente número disponible.</div>
                        @error('numero_lista')<div class="invalid-feedback">{{ $message }}</div>@enderror
<div class="form-text">Opcional al crear; entero de 1 a 200, sin repetirse en el grupo.</div>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i>Guardar</button>
                    <a href="{{ route('inscripciones.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
