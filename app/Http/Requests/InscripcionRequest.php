<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Valida el alta/edición de inscripciones (RF-08). Reglas con base de datos se revisan en el controlador. */
class InscripcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $editando = $this->route('id') !== null;

        return [
            'idAlumnos' => [$editando ? 'prohibited' : 'required', 'integer', 'exists:alumnos,idAlumnos'],
            'idGrupos' => [$editando ? 'prohibited' : 'required', 'integer', 'exists:grupos,idGrupos'],
            'idCiclos_escolares' => ['sometimes', 'integer', 'exists:ciclos_escolares,idCiclos_escolares'],
            'numero_lista' => ['nullable', 'integer', 'min:1', 'max:200', Rule::requiredIf($editando)],
            'fecha_inscripcion' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
