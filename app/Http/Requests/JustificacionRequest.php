<?php

namespace App\Http\Requests;

use App\Support\Formato;

use Illuminate\Foundation\Http\FormRequest;

/** RF-12/RF-13. Datos de una justificación (multipart: el comprobante es opcional). */
class JustificacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $editando = $this->route('id') !== null;

        return [
            'idAsistencias' => [$editando ? 'prohibited' : 'required', 'integer', 'exists:asistencias,idAsistencias'],
            'idMotivos_justificacion' => ['required', 'integer', 'exists:motivos_justificacion,idMotivos_justificacion'],
            'motivo' => ['required', 'string', 'max:1000', Formato::SIN_HTML],
            'documento' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'quitar_documento' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'documento.mimes' => 'El comprobante debe ser PDF, JPG o PNG.',
            'documento.max' => 'El comprobante no debe superar 5 MB.',
        ];
    }
}
