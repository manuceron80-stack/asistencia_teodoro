@php($admin = auth()->user()->esAdministrador())
<div class="encabezado-seccion d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <h1 class="h3 mb-1 text-primary"><i class="bi {{ $m['icono'] }} me-2"></i>{{ $m['titulo'] }}</h1>
        <p class="text-muted mb-0">{{ $admin ? 'Administre los registros.' : 'Consulta de los registros de su grupo.' }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('dashboard') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Regresar al inicio</a>
        @if ($admin)
            <a href="{{ route($m['ruta'].'.create') }}" class="btn btn-success"><i class="bi bi-plus-circle me-1"></i>Nuevo {{ $m['singular'] }}</a>
        @endif
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    @if ($m['buscar'] ?? false)
        <div class="col-md-4">
            <input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Buscar...">
        </div>
    @endif
    @foreach ($filtros as $nombre => $filtro)
        <div class="col-md-3">
            <select name="{{ $nombre }}" class="form-select" aria-label="{{ $filtro['label'] }}">
                <option value="">{{ $filtro['label'] }}: todos</option>
                @foreach ($filtro['opciones'] as $valor => $texto)
                    <option value="{{ $valor }}" @selected((string) request($nombre) === (string) $valor)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
    @endforeach
    <div class="col-auto">
        <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Filtrar</button>
        <a href="{{ route($m['ruta'].'.index') }}" class="btn btn-outline-secondary">Limpiar</a>
    </div>
</form>

<div class="card tarjeta-contenido">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>{{ $m['titulo'] }} registrados</span>
        <span class="badge bg-primary">{{ $paginador->total() }} registro(s)</span>
    </div>
    <div class="card-body p-0">
        @if ($paginador->isEmpty())
            <div class="p-4 text-center text-muted">No hay registros que mostrar.</div>
        @else
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            @foreach ($m['columnas'] as [$etiqueta])
                                <th>{{ $etiqueta }}</th>
                            @endforeach
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($paginador as $fila)
                            @php($id = $fila->{$m['id']})
                            <tr>
                                @foreach ($m['columnas'] as [$etiqueta, $valor])
                                    @php($texto = $valor($fila))
                                    <td>
                                        @if ($texto === 'Activo')
                                            <span class="badge bg-success">Activo</span>
                                        @elseif ($texto === 'Inactivo')
                                            <span class="badge bg-secondary">Inactivo</span>
                                        @else
                                            {{ $texto }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-end acciones-tabla">
                                    @if (Route::has($m['ruta'].'.show'))
                                        <a href="{{ route($m['ruta'].'.show', $id) }}" class="btn btn-info btn-sm text-white">
                                            <i class="bi bi-list-ul me-1"></i>Ver lista
                                        </a>
                                    @endif
                                    @if ($admin)
                                        <a href="{{ route($m['ruta'].'.edit', $id) }}" class="btn btn-warning btn-sm">
                                            <i class="bi bi-pencil-square me-1"></i>Editar
                                        </a>
                                        @if ($m['eliminar'] ?? false)
                                            <form action="{{ route($m['ruta'].'.destroy', $id) }}" method="POST" class="d-inline"
                                                  data-confirm="¿Está seguro de eliminar este registro?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash me-1"></i>Eliminar</button>
                                            </form>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if ($paginador->hasPages())
        <div class="card-footer">{{ $paginador->links() }}</div>
    @endif
</div>
