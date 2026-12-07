<?php

return [
    // Número de ausencias (sin justificar) en el periodo a partir del cual se muestra una alerta por faltas recurrentes.
    'umbral_faltas' => (int) env('ASISTENCIA_UMBRAL_FALTAS', 3),
];
