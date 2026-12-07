@extends('layouts.app')

@section('title', $m['titulo'])

@section('content')
    @include('partials.crud-form')
    <div class="card tarjeta-contenido mt-4">
        <div class="card-header">Restablecer contraseña</div>
        <div class="card-body">
            <form action="{{ route('usuarios.contrasena', $registro->idUsuarios) }}" method="POST" class="row g-2" data-confirm="¿Restablecer la contraseña de este usuario?">
                @csrf
                @method('PUT')
                <div class="col-md-6">
                    <input type="password" name="password" class="form-control" placeholder="Nueva contraseña" autocomplete="new-password" required>
                </div>
                <div class="col-auto"><button class="btn btn-warning" type="submit"><i class="bi bi-key me-1"></i>Restablecer</button></div>
            </form>
        </div>
    </div>
@endsection
