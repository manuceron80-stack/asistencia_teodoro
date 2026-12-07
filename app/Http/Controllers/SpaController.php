<?php

namespace App\Http\Controllers;

/** Sirve el contenedor de la SPA Angular compilada (public/ng/index.html). */
class SpaController extends Controller
{
    public function __invoke()
    {
        $indice = public_path('ng/index.html');

        if (! is_file($indice)) {
            return response('Angular no está compilado. Ejecute: cd frontend && npm run build', 503);
        }

        // Los recursos compilados viven en /ng/; el router de Angular usa base "/".
        $html = preg_replace('/(src|href)="(?!https?:|\/)([^"]+\.(?:js|css|ico))"/', '$1="/ng/$2"', file_get_contents($indice));

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
