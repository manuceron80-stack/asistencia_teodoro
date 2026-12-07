@extends('layouts.app')

@section('title', 'Acceso denegado')

@section('content')
    <div class="text-center py-5">
        <h1 class="display-5 text-primary"><i class="bi bi-shield-lock me-2"></i>403</h1>
        <p class="lead">{{ $exception->getMessage() ?: 'No tiene permiso para acceder a esta sección.' }}</p>
        <a href="{{ route('dashboard') }}" class="btn btn-primary">Regresar al inicio</a>
    </div>
@endsection
