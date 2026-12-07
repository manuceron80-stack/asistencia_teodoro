<?php

namespace App\Support;

/** Expresiones regulares de formato compartidas por las reglas de validación. */
final class Formato
{
    /** Nombres y apellidos: solo letras (con acentos, ñ, ü), espacios, apóstrofe y guion. */
    public const NOMBRE = "regex:/^\\p{L}+(?:[ '\\-]\\p{L}+)*$/u";

    /** Nombres de catálogo (aula, grupo, turno, ciclo, motivo): letras, números, espacio, punto y guion. */
    public const ALFANUMERICO = 'regex:/^[\\p{L}\\p{N}]+(?:[ .\\-][\\p{L}\\p{N}]+)*$/u';

    /** Texto libre sin etiquetas HTML. */
    public const SIN_HTML = 'regex:/^[^<>]*$/u';

    /** Teléfono: solo dígitos, de 7 a 15. */
    public const TELEFONO = 'regex:/^[0-9]{7,15}$/';
}
