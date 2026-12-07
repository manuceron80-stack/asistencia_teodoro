<?php

namespace Database\Seeders;

use App\Models\Alumno;
use App\Models\Asistencia;
use App\Models\Aula;
use App\Models\CicloEscolar;
use App\Models\DiaNoLaborable;
use App\Models\EstadoAsistencia;
use App\Models\Grado;
use App\Models\Grupo;
use App\Models\Inscripcion;
use App\Models\Justificacion;
use App\Models\Maestro;
use App\Models\MotivoJustificacion;
use App\Models\Turno;
use App\Models\Tutor;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Datos FICTICIOS de demostración local (ciclo 2026-2027). Idempotente: usa firstOrCreate y nunca
 * sobrescribe usuarios ni registros existentes. No ejecutar en producción.
 * Con MUESTRA_PRODUCCION=1 (+ MUESTRA_ADMIN, MUESTRA_ADMIN_PASSWORD, MUESTRA_MAESTRO_PASSWORD) puede cargarse en línea.
 * Credenciales de demostración: admin / Admin2026!, maestro1 y maestro2 / Maestro2026!
 */
class DemoSeeder extends Seeder
{
    private const NOMBRES = ['Ana', 'Luis', 'Sofía', 'Mateo', 'Valeria', 'Diego', 'Camila', 'Emiliano', 'Renata', 'Santiago'];
    private const TUTORES = ['Marta', 'Jorge', 'Elena', 'Ricardo', 'Patricia', 'Fernando', 'Gabriela', 'Héctor', 'Lucía', 'Roberto'];
    private const APELLIDOS = ['Ramírez', 'Hernández', 'López', 'García', 'Martínez', 'Torres', 'Flores', 'Vargas'];

    public function run(): void
    {
        if (app()->isProduction() && ! env('MUESTRA_PRODUCCION')) {
            throw new RuntimeException('DemoSeeder no debe ejecutarse en producción.');
        }
        $this->call(CatalogosSeeder::class);

        Usuario::firstOrCreate(['Usuario' => env('MUESTRA_ADMIN', 'admin')], ['Contrasena' => env('MUESTRA_ADMIN_PASSWORD', 'Admin2026!'), 'rol' => 'administrador', 'activo' => true]);

        // Solo se marca activo si no existe otro ciclo activo (un único ciclo activo).
        $ciclo = CicloEscolar::firstOrCreate(['Nombre' => '2026-2027'], [
            'fecha_inicio' => '2026-08-31', 'fecha_fin' => '2027-07-15', 'activo' => ! CicloEscolar::where('activo', 1)->exists(),
        ]);

        // Días de suspensión de ejemplo (fechas aproximadas para la demostración).
        foreach ([['2026-09-16', 'Día de la Independencia'], ['2026-11-02', 'Día de Muertos'], ['2026-11-16', 'Día de la Revolución'],
            ['2026-12-25', 'Navidad'], ['2027-02-01', 'Día de la Constitución'], ['2027-03-15', 'Natalicio de Benito Juárez'], ['2027-05-15', 'Día del Maestro']] as [$fecha, $motivo]) {
            DiaNoLaborable::firstOrCreate(['idCiclos_escolares' => $ciclo->idCiclos_escolares, 'fecha' => $fecha], ['motivo' => $motivo]);
        }

        $matutino = Turno::firstOrCreate(['nombre' => 'Matutino'], ['hora_entrada' => '08:00', 'hora_salida' => '12:30']);
        Turno::firstOrCreate(['nombre' => 'Vespertino'], ['hora_entrada' => '14:00', 'hora_salida' => '18:30']);

        $configuraciones = [
            ['usuario' => 'maestro1', 'nombre' => 'Laura', 'paterno' => 'Mendoza', 'materno' => 'Ruiz', 'grado' => 3, 'aula' => 'Aula 1', 'indice' => 0],
            ['usuario' => 'maestro2', 'nombre' => 'Carlos', 'paterno' => 'Salazar', 'materno' => 'Vega', 'grado' => 5, 'aula' => 'Aula 2', 'indice' => 1],
        ];

        foreach ($configuraciones as $c) {
            $usuario = Usuario::firstOrCreate(['Usuario' => $c['usuario']], ['Contrasena' => env('MUESTRA_MAESTRO_PASSWORD', 'Maestro2026!'), 'rol' => 'maestro', 'activo' => true]);
            $maestro = Maestro::firstOrCreate(['idUsuarios' => $usuario->idUsuarios], [
                'Nombre' => $c['nombre'], 'ap_paterno' => $c['paterno'], 'ap_materno' => $c['materno'], 'telefono' => '5550000'.($c['indice'] + 1).'00',
            ]);
            $aula = Aula::firstOrCreate(['nombre' => $c['aula']], ['capacidad' => 30, 'descripcion' => 'Aula de demostración']);
            $grupo = Grupo::firstOrCreate(
                ['idMaestros' => $maestro->idMaestros, 'idCiclos_escolares' => $ciclo->idCiclos_escolares],
                ['idGrados' => Grado::where('Numero', $c['grado'])->value('idGrados'), 'idTurnos' => $matutino->idTurnos,
                    'idAulas' => $aula->idAulas, 'nombre_Grupo' => 'A'],
            );
            $this->alumnosDemo($c['indice'], $grupo, $ciclo);
        }
    }

    private function alumnosDemo(int $g, Grupo $grupo, CicloEscolar $ciclo): void
    {
        for ($n = 1; $n <= 8; $n++) {
            $serie = $g * 100 + $n;
            // CURP ficticia con formato válido pero que no corresponde a ninguna persona real.
            $curp = 'ZZZX'.sprintf('%06d', 100000 + $serie).'HDFABC0'.($serie % 10);

            $tutor = Tutor::firstOrCreate(['telefono' => '555'.sprintf('%07d', 1000 + $serie)], ['nombre' => self::TUTORES[$serie % 10], 'ap_paterno' => self::APELLIDOS[$serie % 8], 'ap_materno' => self::APELLIDOS[($serie + 5) % 8]]);
            $alumno = Alumno::firstOrCreate(['CURP' => $curp], [
                'idTutores' => $tutor->idTutores,
                'nombre' => self::NOMBRES[($serie + $n) % 10],
                'ap_paterno' => self::APELLIDOS[$serie % 8],
                'ap_materno' => self::APELLIDOS[($serie + 3) % 8],
                'fecha_nacimiento' => (2017 - 2 * $g).'-0'.(($n % 9) + 1).'-1'.($n % 9),
                'activo' => true,
            ]);
            $inscripcion = Inscripcion::firstOrCreate(
                ['idAlumnos' => $alumno->idAlumnos, 'idCiclos_escolares' => $ciclo->idCiclos_escolares],
                ['idGrupos' => $grupo->idGrupos, 'numero_lista' => $n, 'fecha_inscripcion' => '2026-08-31'],
            );
            $this->asistenciasDemo($inscripcion, $ciclo);
        }
    }

    /** Asistencias de los últimos 30 días hábiles con variedad y justificaciones coherentes. */
    private function asistenciasDemo(Inscripcion $inscripcion, CicloEscolar $ciclo): void
    {
        $estados = EstadoAsistencia::pluck('idEstado_asistencia', 'nombre');
        $fin = min(now()->toDateString(), $ciclo->fecha_fin->toDateString());
        $inicio = max(Carbon::parse($fin)->subDays(40)->toDateString(), $ciclo->fecha_inicio->toDateString());
        $inhabiles = DiaNoLaborable::where('idCiclos_escolares', $ciclo->idCiclos_escolares)->pluck('fecha')->map->toDateString()->all();
        $motivos = MotivoJustificacion::pluck('idMotivos_justificacion')->values();

        for ($d = Carbon::parse($inicio); $d->toDateString() <= $fin; $d->addDay()) {
            if ($d->isWeekend() || in_array($d->toDateString(), $inhabiles, true)) {
                continue;
            }
            $azar = crc32($inscripcion->idInscripciones.$d->toDateString()) % 100;
            $estado = $azar < 78 ? 'Presente' : ($azar < 90 ? 'Ausente' : 'Retardo');
            $justificar = $estado === 'Ausente' && $azar % 2 === 0;

            $asistencia = Asistencia::firstOrCreate(
                ['idInscripciones' => $inscripcion->idInscripciones, 'fecha' => $d->toDateString()],
                ['idEstado_asistencia' => $estados[$justificar ? 'Justificada' : $estado], 'hora_registro' => '08:15:00', 'observacion' => null],
            );
            if ($justificar && $asistencia->wasRecentlyCreated) {
                Justificacion::firstOrCreate(['idAsistencias' => $asistencia->idAsistencias], [
                    'idMotivos_justificacion' => $motivos[$azar % $motivos->count()],
                    'motivo' => 'Justificación de demostración',
                    'fecha_registro' => $d->toDateString(),
                ]);
            }
        }
    }
}
