@extends('layouts.app')

@section('title', 'Nueva justificación')

@section('content')
    <div class="encabezado-seccion d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h3 mb-1 text-primary"><i class="bi bi-file-earmark-plus me-2"></i>Registrar justificación</h1>
            <p class="text-muted mb-0">Solo se justifican ausencias; la asistencia pasará a "Justificada".</p>
        </div>
        <a href="{{ route('justificaciones.index') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Regresar</a>
    </div>

    <div class="card tarjeta-contenido">
        <div class="card-header">Datos de la justificación</div>
        <div class="card-body">
            @include('partials.errores')
            <form action="{{ route('justificaciones.store') }}" method="POST" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="row g-3">
                    <div class="col-12">
                        <label for="idAsistencias" class="form-label">Ausencia <span class="text-danger">*</span></label>
                        <select id="idAsistencias" name="idAsistencias" class="form-select @error('idAsistencias') is-invalid @enderror">
                            <option value="">Seleccione...</option>
                            @foreach ($ausencias as $v => $t)<option value="{{ $v }}" @selected((string) old('idAsistencias', $seleccion) === (string) $v)>{{ $t }}</option>@endforeach
                        </select>
                        @error('idAsistencias')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @include('justificaciones.campos', ['registro' => null])
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i>Guardar</button>
                    <a href="{{ route('justificaciones.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
