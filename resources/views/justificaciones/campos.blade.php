@php($registro = $registro ?? null)
<div class="col-md-6">
    <label for="idMotivos_justificacion" class="form-label">Motivo <span class="text-danger">*</span></label>
    <select id="idMotivos_justificacion" name="idMotivos_justificacion" class="form-select @error('idMotivos_justificacion') is-invalid @enderror">
        <option value="">Seleccione...</option>
        @foreach ($motivos as $v => $t)<option value="{{ $v }}" @selected((string) old('idMotivos_justificacion', $registro->idMotivos_justificacion ?? '') === (string) $v)>{{ $t }}</option>@endforeach
    </select>
    @error('idMotivos_justificacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text">Obligatorio. Elija una opción de la lista.</div>
</div>
<div class="col-md-6">
    <label for="documento" class="form-label">Comprobante (PDF, JPG o PNG, máx. 5 MB)</label>
    <input type="file" id="documento" name="documento" accept=".pdf,.jpg,.jpeg,.png" class="form-control @error('documento') is-invalid @enderror">
    @error('documento')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text">Opcional. Solo PDF, JPG o PNG de hasta 5 MB.</div>
    @if ($registro && $registro->tiene_documento)
        <div class="form-check mt-2">
            <input type="checkbox" class="form-check-input" id="quitar_documento" name="quitar_documento" value="1">
            <label class="form-check-label" for="quitar_documento">Quitar el comprobante actual</label>
            <a href="{{ route('justificaciones.documento', $registro->idJustificaciones) }}" class="ms-2">Descargar actual</a>
        </div>
    @endif
</div>
<div class="col-12">
    <label for="motivo" class="form-label">Descripción <span class="text-danger">*</span></label>
    <textarea id="motivo" name="motivo" data-formato="texto" rows="3" maxlength="1000" class="form-control @error('motivo') is-invalid @enderror">{{ old('motivo', $registro->motivo ?? '') }}</textarea>
    @error('motivo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text">Obligatorio. Máximo 1000 caracteres; no se permiten los símbolos < ni >.</div>
</div>
