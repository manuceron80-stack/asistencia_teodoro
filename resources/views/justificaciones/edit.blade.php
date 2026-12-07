@extends('layouts.app')

@section('title', 'Editar justificación')

@section('content')
    <div class="encabezado-seccion d-flex justify-content-between align-items-center">
        <div>
            <h1 class="h3 mb-1 text-primary"><i class="bi bi-file-earmark-text me-2"></i>Editar justificación</h1>
            <p class="text-muted mb-0">Falta del {{ $registro->asistencia->fecha ?? '' }}</p>
        </div>
        <a href="{{ route('justificaciones.index') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Regresar</a>
    </div>

    <div class="card tarjeta-contenido">
        <div class="card-header">Datos de la justificación</div>
        <div class="card-body">
            @include('partials.errores')
            <form action="{{ route('justificaciones.update', $registro->idJustificaciones) }}" method="POST" enctype="multipart/form-data" novalidate>
                @csrf @method('PUT')
                <div class="row g-3">
                    @include('justificaciones.campos')
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i>Guardar</button>
                    <a href="{{ route('justificaciones.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
