@extends('layouts.app')

@section('title', 'Sesión expirada')

@section('content')
    <div class="text-center py-5">
        <h1 class="display-5 text-primary"><i class="bi bi-clock-history me-2"></i>419</h1>
        <p class="lead">La página expiró. Recargue el formulario e intente de nuevo.</p>
        <a href="{{ route('login') }}" class="btn btn-primary">Ir al inicio de sesión</a>
    </div>
@endsection
