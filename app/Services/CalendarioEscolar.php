<?php

namespace App\Services;

use App\Models\CicloEscolar;
use App\Models\DiaNoLaborable;
use Carbon\CarbonInterface;

/** RN-13, RN-20: decide si una fecha admite captura de asistencia. */
class CalendarioEscolar
{
    /** Devuelve el motivo del bloqueo o null si la fecha es válida para capturar. */
    public function motivoBloqueo(CicloEscolar $ciclo, CarbonInterface $fecha): ?string
    {
        if ($fecha->toDateString() > now()->toDateString()) {
            return 'No se puede capturar asistencia en fechas futuras.';
        }
        if ($fecha->toDateString() < $ciclo->fecha_inicio->toDateString() || $fecha->toDateString() > $ciclo->fecha_fin->toDateString()) {
            return 'La fecha está fuera del ciclo escolar.';
        }
        if ($fecha->isWeekend()) {
            return 'Los fines de semana no se captura asistencia.';
        }
        $dia = DiaNoLaborable::where('idCiclos_escolares', $ciclo->idCiclos_escolares)->whereDate('fecha', $fecha->toDateString())->first();
        if ($dia) {
            return "Día no laborable: {$dia->motivo}.";
        }

        return null;
    }
}
