<?php

namespace Tests;

use App\Models\Alumno;
use App\Models\Aula;
use App\Models\CicloEscolar;
use App\Models\Grado;
use App\Models\Grupo;
use App\Models\Inscripcion;
use App\Models\Maestro;
use App\Models\Tutor;
use App\Models\Turno;
use App\Models\Usuario;
use Carbon\Carbon;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

/**
 * Las pruebas corren SOLO contra la base asistencia_teodoro_test y dentro de una transacción
 * que se revierte; nunca usan RefreshDatabase ni tocan asistencia_teodoro.
 */
abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! str_ends_with((string) config('database.connections.mysql.database'), '_test')) {
            throw new RuntimeException('Las pruebas solo pueden usar una base de datos que termine en _test.');
        }
        Carbon::setTestNow('2026-11-25 10:00:00'); // miércoles
        $this->seed(CatalogosSeeder::class);
    }

    protected function crearUsuario(string $rol = 'maestro', bool $activo = true, ?string $nombre = null): Usuario
    {
        static $n = 0;

        return Usuario::create(['Usuario' => $nombre ?? 'u'.(++$n), 'Contrasena' => 'Clave12345', 'rol' => $rol, 'activo' => $activo]);
    }

    /** Ciclo 2026-2027 con un grupo, su maestro y alumnos inscritos. */
    protected function crearEscenario(int $alumnos = 2, int $capacidad = 30, string $sufijo = 'A'): array
    {
        $ciclo = CicloEscolar::firstOrCreate(['Nombre' => 'T-2026-2027'], ['fecha_inicio' => '2026-08-31', 'fecha_fin' => '2027-07-15', 'activo' => true]);
        $turno = Turno::firstOrCreate(['nombre' => 'T-Matutino'], ['hora_entrada' => '08:00', 'hora_salida' => '12:30']);
        $usuario = $this->crearUsuario('maestro');
        $maestro = Maestro::create(['idUsuarios' => $usuario->idUsuarios, 'Nombre' => 'Prueba', 'ap_paterno' => 'Maestro']);
        $aula = Aula::create(['nombre' => 'Aula-'.$sufijo.uniqid(), 'capacidad' => $capacidad]);
        $grupo = Grupo::create([
            'idMaestros' => $maestro->idMaestros, 'idGrados' => Grado::where('Numero', 3)->value('idGrados'),
            'idCiclos_escolares' => $ciclo->idCiclos_escolares, 'idTurnos' => $turno->idTurnos, 'idAulas' => $aula->idAulas, 'nombre_Grupo' => $sufijo,
        ]);
        $inscripciones = [];
        for ($i = 1; $i <= $alumnos; $i++) {
            $inscripciones[] = $this->inscribir($grupo, $i);
        }

        return compact('ciclo', 'usuario', 'maestro', 'grupo', 'inscripciones', 'aula', 'turno');
    }

    protected function inscribir(Grupo $grupo, int $numero): Inscripcion
    {
        $tutor = Tutor::firstOrCreate(['nombre' => 'Tutor', 'ap_paterno' => 'Prueba'], ['telefono' => '5551234567']);
        $alumno = Alumno::create([
            'idTutores' => $tutor->idTutores, 'CURP' => 'ZZZX'.sprintf('%06d', random_int(0, 999999)).'HDFABC'.random_int(0, 9).random_int(0, 9),
            'nombre' => 'Alumno'.$numero, 'ap_paterno' => 'Ficticio', 'fecha_nacimiento' => '2017-03-10', 'activo' => true,
        ]);

        return Inscripcion::create([
            'idAlumnos' => $alumno->idAlumnos, 'idGrupos' => $grupo->idGrupos, 'idCiclos_escolares' => $grupo->idCiclos_escolares,
            'numero_lista' => $numero, 'fecha_inscripcion' => '2026-08-31',
        ]);
    }
}
