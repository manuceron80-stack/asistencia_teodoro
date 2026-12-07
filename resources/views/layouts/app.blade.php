<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Control de asistencia') - Primaria Teodoro R. Guerrero</title>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/estilos.css') }}" rel="stylesheet">
</head>
<body>
@auth
    @php
        $admin = auth()->user()->esAdministrador();
        $enlaces = [
            ['dashboard', 'dashboard', '📊', 'Panel'],
            ['asistencias.*', 'asistencias.pase', '✅', 'Pase de lista'],
            ['historial.*', 'historial.index', '📅', 'Historial'],
            ['justificaciones.*', 'justificaciones.index', '📝', 'Justificaciones'],
            ['reportes.*', 'reportes.index', '📈', 'Reportes'],
            ['grupos.*', 'grupos.index', $admin ? '👥' : '👩‍🏫', $admin ? 'Grupos' : 'Mi grupo'],
            ['alumnos.*', 'alumnos.index', '🧒', 'Alumnos'],
            ['tutores.*', 'tutores.index', '🧑‍🤝‍🧑', 'Tutores'],
        ];
        if ($admin) {
            $enlaces = array_merge($enlaces, [
                ['inscripciones.*', 'inscripciones.index', '📋', 'Inscripciones'],
                ['usuarios.*', 'usuarios.index', '🔑', 'Cuentas'],
                ['maestros.*', 'maestros.index', '👩‍🏫', 'Maestros'],
                ['ciclos.*', 'ciclos.index', '🗓️', 'Ciclos escolares'],
                ['grados.*', 'grados.index', '🎓', 'Grados'],
                ['turnos.*', 'turnos.index', '⏰', 'Turnos'],
                ['aulas.*', 'aulas.index', '🚪', 'Aulas'],
                ['dias-no-laborables.*', 'dias-no-laborables.index', '🚫', 'Calendario'],
                ['motivos.*', 'motivos.index', '💬', 'Motivos'],
            ]);
        }
    @endphp
    <div class="d-flex min-vh-100">
        <nav class="sidebar bg-dark text-white p-3" id="sidebar">
            <div class="fw-bold mb-3 border-bottom pb-3">🏫 Teodoro R. Guerrero</div>
            <ul class="nav nav-pills flex-column gap-1">
                @foreach ($enlaces as [$patron, $ruta, $icono, $texto])
                    <li class="nav-item">
                        <a class="nav-link text-white {{ request()->routeIs($patron) ? 'active' : '' }}" href="{{ route($ruta) }}">{{ $icono }} {{ $texto }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
        <div class="flex-grow-1 d-flex flex-column" style="min-width:0">
            <header class="bg-white border-bottom px-3 py-2 d-flex align-items-center gap-3 d-print-none">
                <button class="btn btn-outline-secondary d-md-none" type="button" id="btnMenu" aria-label="Menú">☰</button>
                <div class="ms-auto text-end">
                    <div class="fw-semibold">{{ auth()->user()->Usuario }}</div>
                    <span class="badge {{ $admin ? 'bg-primary' : 'bg-success' }}">{{ $admin ? 'administrador' : 'maestro' }}</span>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">Cerrar sesión</button>
                </form>
            </header>
            <main class="p-3 p-md-4 bg-light flex-grow-1">
                @include('layouts.mensajes')
                @yield('content')
            </main>
        </div>
    </div>
@else
    <main class="bg-light min-vh-100 d-flex align-items-center justify-content-center p-3">
        <div class="w-100" style="max-width:420px">
            @include('layouts.mensajes')
            @yield('content')
        </div>
    </main>
@endauth
    <script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/funciones.js') }}"></script>
</body>
</html>
