<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\Request;

/**
 * CRUD web genérico (index/create/store/edit/update/destroy) para los módulos administrativos.
 * Cada módulo hijo solo describe su configuración (columnas, campos, controlador de negocio).
 *
 * Claves de modulo(): titulo, singular, icono, ruta, api, id, columnas [[etiqueta, fn($fila)]],
 * campos [[name, label, tipo, req?, opciones?, max?, ayuda?, col?, solo_crear?, default?]],
 * filtros [[name, label, opciones]], eliminar (bool), buscar (bool).
 */
abstract class ModuloController extends WebController
{
    abstract protected function modulo(): array;

    /** @return array<string,array<int|string,string>> opciones de los filtros del listado */
    protected function filtros(): array
    {
        return [];
    }

    /** Opciones de los campos tipo select (por nombre de campo). */
    protected function opcionesCampos(): array
    {
        return [];
    }

    public function index(Request $request)
    {
        $m = $this->modulo();
        $paginador = $this->lista($m['api'], $request->query());

        return view($m['ruta'].'.index', ['m' => $m, 'paginador' => $paginador, 'filtros' => $this->filtros()]);
    }

    public function create()
    {
        return view($this->modulo()['ruta'].'.create', $this->datosFormulario(null));
    }

    public function store()
    {
        $m = $this->modulo();

        return $this->resultado($this->llamar($m['api'], 'store', mismaPeticion: true), route($m['ruta'].'.index'));
    }

    public function edit(int $id)
    {
        $m = $this->modulo();
        $registro = $this->datos($this->llamar($m['api'], 'show', params: ['id' => $id]));

        return view($m['ruta'].'.edit', $this->datosFormulario($registro));
    }

    public function update(int $id)
    {
        $m = $this->modulo();

        return $this->resultado($this->llamar($m['api'], 'update', params: ['id' => $id], mismaPeticion: true), route($m['ruta'].'.index'));
    }

    public function destroy(int $id)
    {
        $m = $this->modulo();

        return $this->resultado($this->llamar($m['api'], 'destroy', params: ['id' => $id], mismaPeticion: true), route($m['ruta'].'.index'));
    }

    private function datosFormulario(?object $registro): array
    {
        return ['m' => $this->modulo(), 'registro' => $registro, 'opciones' => $this->opcionesCampos()];
    }
}
