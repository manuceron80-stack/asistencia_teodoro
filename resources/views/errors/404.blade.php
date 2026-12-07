@extends('layouts.app')

@section('title', 'No encontrado')

@section('content')
    <div class="text-center py-5">
        <h1 class="display-5 text-primary"><i class="bi bi-search me-2"></i>404</h1>
        <p class="lead">La página o el registro solicitado no existe.</p>
        <a href="{{ route('dashboard') }}" class="btn btn-primary">Regresar al inicio</a>
    </div>
@endsection
