<?php

namespace App\Http\Requests;

use App\Support\Formato;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** RF-10. Lote de pase de lista. "Justificada" no es válida aquí: se asigna al guardar una justificación. */
class AsistenciaLoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'idGrupos' => ['required', 'integer', 'exists:grupos,idGrupos'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'registros' => ['required', 'array', 'min:1', 'max:200'],
            'registros.*.idInscripciones' => ['required', 'integer', 'distinct'],
            'registros.*.estado' => ['required', Rule::in(['Presente', 'Ausente', 'Retardo'])],
            'registros.*.observacion' => ['nullable', 'string', 'max:500', Formato::SIN_HTML],
            'confirmar_cambio_justificada' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['registros.*.estado.in' => 'El estado debe ser Presente, Ausente o Retardo.'];
    }
}
