@php
    $editando = $registro !== null;
@endphp
<div class="encabezado-seccion d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <h1 class="h3 mb-1 text-primary">
            <i class="bi {{ $m['icono'] }} me-2"></i>{{ $editando ? 'Editar' : 'Registrar' }} {{ $m['singular'] }}
        </h1>
        <p class="text-muted mb-0">Los campos marcados con * son obligatorios.</p>
    </div>
    <a href="{{ route($m['ruta'].'.index') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>Regresar</a>
</div>

<div class="card tarjeta-contenido">
    <div class="card-header">Datos del registro</div>
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Por favor corrija los siguientes errores:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ $editando ? route($m['ruta'].'.update', $registro->{$m['id']}) : route($m['ruta'].'.store') }}" method="POST" novalidate>
            @csrf
            @if ($editando) @method('PUT') @endif

            <div class="row g-3">
                @foreach ($m['campos'] as $c)
                    @continue($editando && ($c['solo_crear'] ?? false))
                    @php
                        $n = $c['name'];
                        $valor = old($n, $editando ? ($registro->$n ?? null) : ($c['default'] ?? null));
                        if (($c['tipo'] ?? '') === 'time' && is_string($valor)) {
                            $valor = substr($valor, 0, 5);
                        }
                    @endphp
                    <div class="col-md-{{ $c['col'] ?? 6 }}">
                        @if ($c['tipo'] === 'checkbox')
                            <div class="form-check form-switch mt-4">
                                <input type="hidden" name="{{ $n }}" value="0">
                                <input type="checkbox" class="form-check-input" id="{{ $n }}" name="{{ $n }}" value="1" @checked($valor)>
                                <label class="form-check-label" for="{{ $n }}">{{ $c['label'] }}</label>
                                @isset($c['ayuda'])<div class="form-text">{{ $c['ayuda'] }}</div>@endisset
                            </div>
                        @else
                            <label for="{{ $n }}" class="form-label">{{ $c['label'] }} @if ($c['req'] ?? false)<span class="text-danger">*</span>@endif</label>
                            @if ($c['tipo'] === 'select')
                                <select id="{{ $n }}" name="{{ $n }}" class="form-select @error($n) is-invalid @enderror">
                                    <option value="">Seleccione...</option>
                                    @foreach ($opciones[$n] ?? [] as $v => $texto)
                                        <option value="{{ $v }}" @selected((string) $valor === (string) $v)>{{ $texto }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="{{ $c['tipo'] }}" id="{{ $n }}" name="{{ $n }}"
                                       value="{{ $c['tipo'] === 'password' ? '' : $valor }}"
                                       @isset($c['max']) @if ($c['tipo'] === 'number') max="{{ $c['max'] }}" @else maxlength="{{ $c['max'] }}" @endif @endisset
                                       @isset($c['min']) min="{{ $c['min'] }}" @endisset
                                       class="form-control @error($n) is-invalid @enderror"
                                       @isset($c['formato']) data-formato="{{ $c['formato'] }}" @endisset
                                       @if (($c['formato'] ?? '') === 'nombre') pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+([ '\-][A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*" title="Solo letras, espacios, apóstrofe y guion" @endif
                                       @if (($c['formato'] ?? '') === 'alfanum') pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9]+([ .\-][A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9]+)*" title="Letras, números, espacios, punto y guion" @endif
                                       @if (($c['formato'] ?? '') === 'usuario') pattern="[A-Za-z0-9._\-]{3,50}" title="Letras, números, punto, guion y guion bajo (mínimo 3)" @endif
                                       @if (($c['formato'] ?? '') === 'telefono') pattern="[0-9]{7,15}" inputmode="numeric" minlength="7" title="Solo dígitos, de 7 a 15" @endif
                                       @if (($c['formato'] ?? '') === 'curp') pattern="[A-Z]{4}[0-9]{6}[HMX][A-Z]{2}[A-Z]{3}[A-Z0-9][0-9]" minlength="18" style="text-transform:uppercase" title="CURP de 18 caracteres en mayúsculas" @endif
                                       @if ($c['tipo'] === 'password') autocomplete="new-password" @endif>
                            @endif
                            @error($n)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            @php
                                $reglas = [($c['req'] ?? false) ? 'Obligatorio.' : 'Opcional.'];
                                $tipo = $c['tipo'];
                                if ($tipo === 'select') { $reglas[] = 'Elija una opción de la lista.'; }
                                elseif ($tipo === 'date') { $reglas[] = 'Fecha válida (AAAA-MM-DD).'; }
                                elseif ($tipo === 'time') { $reglas[] = 'Hora válida (HH:MM).'; }
                                elseif ($tipo === 'number') { $reglas[] = 'Número entero'.(isset($c['min'], $c['max']) ? ' de '.$c['min'].' a '.$c['max'] : '').'.'; }
                                elseif (isset($c['max']) && ! in_array($c['formato'] ?? '', ['curp', 'telefono'], true)) { $reglas[] = 'Máximo '.$c['max'].' caracteres.'; }
                                $reglas[] = [
                                    'nombre' => 'Solo letras (con acentos, ñ), espacios, apóstrofe y guion; sin números ni símbolos.',
                                    'alfanum' => 'Solo letras, números, espacios, punto y guion.',
                                    'texto' => 'No se permiten los símbolos < ni >.',
                                    'telefono' => 'Solo dígitos, de 7 a 15, sin espacios ni símbolos.',
                                ][$c['formato'] ?? ''] ?? null;
                                $reglas = array_filter($reglas);
                                if (isset($c['ayuda'])) { $reglas[] = $c['ayuda']; }
                                if (isset($c['regla'])) { $reglas[] = $c['regla']; }
                            @endphp
                            <div class="form-text">{{ implode(' ', $reglas) }}</div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-success"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="{{ route($m['ruta'].'.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
