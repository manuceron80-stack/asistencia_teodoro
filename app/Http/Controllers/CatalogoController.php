<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * CRUD genérico para catálogos y registros administrativos.
 * Cada controlador hijo define modelo, reglas de validación y reglas de negocio propias.
 * La eliminación respeta las claves foráneas: si hay registros relacionados responde 409 (RN-16).
 */
abstract class CatalogoController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function modelo(): string;

    abstract protected function reglas(Request $request, ?Model $registro): array;

    /** Columnas donde actúa el parámetro ?buscar= */
    protected function columnasBusqueda(): array
    {
        return [];
    }

    protected function relaciones(): array
    {
        return [];
    }

    protected function ordenar(Builder $consulta): Builder
    {
        $modelo = new ($this->modelo());

        return $consulta->orderBy($modelo->getKeyName());
    }

    /** Punto de extensión: filtros propios y alcance por rol. */
    protected function consultaBase(Request $request): Builder
    {
        return ($this->modelo())::query();
    }

    /** Reglas de negocio extra; devuelve una respuesta de error o null si todo es válido. */
    protected function validarNegocio(array $datos, ?Model $registro): ?JsonResponse
    {
        return null;
    }

    protected function presentar(Model $registro): Model
    {
        return $registro->load($this->relaciones());
    }

    public function index(Request $request)
    {
        $consulta = $this->consultaBase($request)->with($this->relaciones());

        if (($texto = trim((string) $request->input('buscar', ''))) !== '' && $this->columnasBusqueda()) {
            $consulta->where(function (Builder $q) use ($texto) {
                foreach ($this->columnasBusqueda() as $columna) {
                    $q->orWhere($columna, 'like', "%{$texto}%");
                }
            });
        }

        return $this->listar($this->ordenar($consulta), $request);
    }

    public function show(Request $request, int $id)
    {
        $registro = $this->consultaBase($request)->findOrFail($id);

        return $this->ok($this->presentar($registro));
    }

    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas($request, null));

        return DB::transaction(function () use ($datos) {
            if ($error = $this->validarNegocio($datos, null)) {
                return $error;
            }
            $registro = ($this->modelo())::create($datos);

            return $this->creado($this->presentar($registro->refresh()));
        });
    }

    public function update(Request $request, int $id)
    {
        $registro = ($this->modelo())::findOrFail($id);
        $datos = $request->validate($this->reglas($request, $registro));

        return DB::transaction(function () use ($datos, $registro) {
            if ($error = $this->validarNegocio($datos, $registro)) {
                return $error;
            }
            $registro->update($datos);

            return $this->ok($this->presentar($registro->refresh()), 'Registro actualizado');
        });
    }

    public function destroy(int $id)
    {
        $registro = ($this->modelo())::findOrFail($id);

        try {
            $registro->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return $this->error('No se puede eliminar: tiene registros relacionados. Conserve el historial o desactive el registro.', 409);
        }

        return $this->ok(null, 'Registro eliminado');
    }
}
