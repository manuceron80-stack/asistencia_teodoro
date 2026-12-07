<?php

namespace Database\Seeders;

use App\Models\EstadoAsistencia;
use App\Models\Grado;
use App\Models\MotivoJustificacion;
use Illuminate\Database\Seeder;

/** Catálogos de referencia. Idempotente: no duplica ni pisa registros existentes. */
class CatalogosSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([1 => 'Primero', 2 => 'Segundo', 3 => 'Tercero', 4 => 'Cuarto', 5 => 'Quinto', 6 => 'Sexto'] as $numero => $nombre) {
            Grado::firstOrCreate(['Numero' => $numero], ['descripcion' => $nombre]);
        }

        foreach ([['Presente', 'Alumno presente'], ['Ausente', 'Alumno ausente'], ['Retardo', 'Llegada tardia'], ['Justificada', 'Falta justificada']] as [$nombre, $desc]) {
            EstadoAsistencia::firstOrCreate(['nombre' => $nombre], ['Descripcion' => $desc]);
        }

        foreach ([['Enfermedad', 'Motivo de salud'], ['Cita médica', 'Consulta médica'], ['Situación familiar', 'Asunto familiar'], ['Otros', 'Otro motivo']] as [$nombre, $desc]) {
            MotivoJustificacion::firstOrCreate(['nombre' => $nombre], ['descripcion' => $desc]);
        }
    }
}
