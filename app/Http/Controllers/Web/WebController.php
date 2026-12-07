<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base de los controladores web (Blade). No duplica reglas de negocio: reutiliza los controladores
 * existentes (validación, permisos por grupo, transacciones, capacidad, calendario) y traduce su
 * respuesta JSON a vistas, redirecciones y mensajes flash.
 */
abstract class WebController extends Controller
{
    /**
     * Invoca un método del controlador de negocio.
     * - $query: se ejecuta con una petición GET independiente (listados y catálogos).
     * - $mismaPeticion: usa la petición actual (formularios; así se validan sus datos y archivos).
     */
    protected function llamar(string $clase, string $metodo, array $query = [], array $params = [], bool $mismaPeticion = false): Response
    {
        $original = request();
        if ($mismaPeticion) {
            return app()->call([app($clase), $metodo], $params);
        }

        $sub = Request::create('/', 'GET', $query);
        $sub->setUserResolver($original->getUserResolver());
        $sub->setRouteResolver($original->getRouteResolver());
        if ($original->hasSession()) {
            $sub->setLaravelSession($original->session());
        }

        app()->instance('request', $sub);
        try {
            return app()->call([app($clase), $metodo], $params);
        } finally {
            app()->instance('request', $original);
        }
    }

    protected function datos(JsonResponse $respuesta): mixed
    {
        return $respuesta->getData()->datos ?? null;
    }

    /** Listado paginado ({items, meta}) convertido en paginador de Laravel con enlaces Bootstrap. */
    protected function lista(string $clase, array $query = []): LengthAwarePaginator
    {
        $d = $this->datos($this->llamar($clase, 'index', $query));

        return new LengthAwarePaginator($d->items, $d->meta->total, $d->meta->por_pagina, $d->meta->pagina, [
            'path' => url()->current(),
            'query' => request()->query(),
        ]);
    }

    /** Todos los registros (para selects y filtros). */
    protected function todos(string $clase, array $query = []): array
    {
        return $this->datos($this->llamar($clase, 'index', $query + ['todos' => 1]))->items;
    }

    /** @return array<int|string,string> valor => texto */
    protected function opciones(string $clase, string $valor, Closure $texto, array $query = []): array
    {
        $r = [];
        foreach ($this->todos($clase, $query) as $o) {
            $r[$o->$valor] = $texto($o);
        }

        return $r;
    }

    /** Traduce la respuesta JSON de negocio: éxito → redirección con mensaje; error → vuelve al formulario. */
    protected function resultado(JsonResponse $respuesta, string $destino): RedirectResponse
    {
        $d = $respuesta->getData(true);

        if ($respuesta->getStatusCode() >= 400) {
            return back()->withInput()->with('error', $d['mensaje'] ?? 'No se pudo completar la operación.')
                ->withErrors($d['errores'] ?? []);
        }

        return redirect($destino)->with('success', $d['mensaje'] ?? 'Operación correcta');
    }

    protected function nombreCompleto(?object $p, string $nombre = 'nombre'): string
    {
        return $p ? trim(($p->ap_paterno ?? '').' '.($p->ap_materno ?? '').' '.($p->$nombre ?? '')) : '';
    }
}
