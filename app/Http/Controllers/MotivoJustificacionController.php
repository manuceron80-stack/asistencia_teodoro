<?php

namespace App\Http\Controllers;

use App\Support\Formato;

use App\Models\MotivoJustificacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** RF-17. Catálogo de motivos de justificación. */
class MotivoJustificacionController extends CatalogoController
{
    protected function modelo(): string
    {
        return MotivoJustificacion::class;
    }

    protected function columnasBusqueda(): array
    {
        return ['nombre', 'descripcion'];
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [
            'nombre' => ['required', 'string', 'max:50', Formato::ALFANUMERICO, Rule::unique('motivos_justificacion', 'nombre')->ignore($registro?->idMotivos_justificacion, 'idMotivos_justificacion')],
            'descripcion' => ['nullable', 'string', 'max:150', Formato::SIN_HTML],
        ];
    }
}
