<?php

namespace App\Http\Controllers;

use App\Support\Formato;

use App\Models\Alumno;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * RF-07. Alumnos. No se eliminan (RN-16): se desactivan con activo=false y conservan su historial.
 * El maestro ve únicamente alumnos inscritos en sus grupos (también inactivos, para consultar historial).
 */
class AlumnoController extends CatalogoController
{
    protected function modelo(): string
    {
        return Alumno::class;
    }

    protected function relaciones(): array
    {
        return ['tutor', 'inscripciones.grupo:idGrupos,nombre_Grupo,idGrados,idCiclos_escolares', 'inscripciones.ciclo:idCiclos_escolares,Nombre'];
    }

    protected function columnasBusqueda(): array
    {
        return ['nombre', 'ap_paterno', 'ap_materno', 'CURP'];
    }

    protected function consultaBase(Request $request): Builder
    {
        $consulta = Alumno::query();

        if (! $this->esAdmin()) {
            $consulta->whereHas('inscripciones', fn ($q) => $q->whereIn('idGrupos', $this->gruposPermitidos()->select('idGrupos')));
        }

        return $consulta
            ->when($request->filled('activo'), fn ($q) => $q->where('activo', $request->boolean('activo')))
            ->when($request->filled('idGrupos'), fn ($q) => $q->whereHas('inscripciones', fn ($i) => $i->where('idGrupos', $request->integer('idGrupos'))))
            ->when($request->filled('idCiclos_escolares') && ! $request->boolean('sin_inscripcion_en_ciclo'),
                fn ($q) => $q->whereHas('inscripciones', fn ($i) => $i->where('idCiclos_escolares', $request->integer('idCiclos_escolares'))))
            ->when($request->boolean('sin_inscripcion_en_ciclo') && $request->filled('idCiclos_escolares'),
                fn ($q) => $q->whereDoesntHave('inscripciones', fn ($i) => $i->where('idCiclos_escolares', $request->integer('idCiclos_escolares'))));
    }

    protected function ordenar(\Illuminate\Database\Eloquent\Builder $consulta): \Illuminate\Database\Eloquent\Builder
    {
        return $consulta->orderBy('ap_paterno')->orderBy('ap_materno')->orderBy('nombre');
    }

    protected function reglas(Request $request, ?Model $registro): array
    {
        return [
            'idTutores' => ['required', 'integer', 'exists:tutores,idTutores'],
            'CURP' => ['required', 'string', 'size:18', 'regex:/^[A-Z]{4}[0-9]{6}[HMX][A-Z]{2}[A-Z]{3}[A-Z0-9][0-9]$/',
                Rule::unique('alumnos', 'CURP')->ignore($registro?->idAlumnos, 'idAlumnos')],
            'nombre' => ['required', 'string', 'max:50', Formato::NOMBRE],
            'ap_paterno' => ['required', 'string', 'max:50', Formato::NOMBRE],
            'ap_materno' => ['nullable', 'string', 'max:50', Formato::NOMBRE],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before:today'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function store(Request $request)
    {
        $request->merge(['CURP' => strtoupper((string) $request->input('CURP'))]);

        return parent::store($request);
    }

    public function update(Request $request, int $id)
    {
        $request->merge(['CURP' => strtoupper((string) $request->input('CURP'))]);

        return parent::update($request, $id);
    }
}
