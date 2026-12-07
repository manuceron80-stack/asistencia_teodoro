@extends('layouts.app')

@section('title', 'Iniciar sesión')

@section('content')
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 text-center mb-1">🏫 Teodoro R. Guerrero</h1>
            <p class="text-center text-muted mb-4">Control de asistencia</p>
            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('login.entrar') }}" method="POST" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="Usuario" class="form-label">Usuario</label>
                    <input type="text" id="Usuario" name="Usuario" value="{{ old('Usuario') }}" maxlength="50"
                           class="form-control @error('Usuario') is-invalid @enderror" autocomplete="username" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" id="password" name="password" maxlength="255"
                           class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Entrar
                </button>
            </form>
        </div>
    </div>
@endsection
