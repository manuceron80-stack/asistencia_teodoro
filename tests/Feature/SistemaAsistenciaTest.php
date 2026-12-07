<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\DiaNoLaborable;
use App\Models\EstadoAsistencia;
use App\Models\Justificacion;
use App\Models\MotivoJustificacion;
use App\Models\Usuario;
use Tests\TestCase;

class SistemaAsistenciaTest extends TestCase
{
    private function lote(array $e, string $fecha, string $estado = 'Ausente', array $extra = []): array
    {
        return array_merge([
            'idGrupos' => $e['grupo']->idGrupos, 'fecha' => $fecha,
            'registros' => [['idInscripciones' => $e['inscripciones'][0]->idInscripciones, 'estado' => $estado]],
        ], $extra);
    }

    public function test_login_logout_y_contrasena_oculta(): void
    {
        $u = $this->crearUsuario('administrador', true, 'adm_t');
        $r = $this->postJson('/api/login', ['Usuario' => 'adm_t', 'password' => 'Clave12345']);
        $r->assertOk()->assertJsonPath('correcto', true);
        $this->assertStringNotContainsString('Contrasena', $r->getContent());
        $this->getJson('/api/usuario-actual')->assertOk();
        $this->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/usuario-actual')->assertStatus(401);
    }

    public function test_credenciales_invalidas_y_cuenta_inactiva(): void
    {
        $this->crearUsuario('maestro', false, 'inactivo_t');
        $this->postJson('/api/login', ['Usuario' => 'inactivo_t',         'password' => 'Clave12345'])->assertStatus(401);
                $this->postJson('/api/login', ['Usuario' => 'noexiste', 'password' => 'x'])->assertStatus(401);
    }

    public function test_cuenta_desactivada_pierde_acceso_en_la_siguiente_peticion(): void
    {
        $u = $this->crearUsuario('maestro');
        $this->actingAs($u)->getJson('/api/grados')->assertOk();
        $u->update(['activo' => false]);
        $this->getJson('/api/grados')->assertStatus(401);
    }

    public function test_maestro_no_accede_a_otro_grupo_ni_a_rutas_admin(): void
    {
        $a = $this->crearEscenario(2, 30, 'A');
        $b = $this->crearEscenario(2, 30, 'B');
        $this->actingAs($a['usuario']);
        $this->getJson('/api/grupos/'.$b['grupo']->idGrupos)->assertStatus(403);
        $this->getJson('/api/grupos/'.$b['grupo']->idGrupos.'/alumnos')->assertStatus(403);
        $this->getJson('/api/asistencias/pase?idGrupos='.$b['grupo']->idGrupos.'&fecha=2026-11-24')->assertStatus(403);
        $this->postJson('/api/asistencias/lote', $this->lote($b, '2026-11-24', 'Presente'))->assertStatus(403);
        $this->getJson('/api/usuarios')->assertStatus(403);
        $this->postJson('/api/aulas', ['nombre' => 'X', 'capacidad' => 5])->assertStatus(403);
    }

    public function test_pase_de_lista_guarda_y_actualiza_sin_duplicar(): void
    {
        $e = $this->crearEscenario();
        $this->actingAs($e['usuario']);
        $this->postJson('/api/asistencias/lote', $this->lote($e, '2026-11-24', 'Ausente'))->assertOk();
        $this->postJson('/api/asistencias/lote', $this->lote($e, '2026-11-24', 'Retardo'))->assertOk();
        $this->assertSame(1, Asistencia::where('fecha', '2026-11-24')->count());
        $this->assertSame('Retardo', Asistencia::first()->estado->nombre);
    }

    public function test_calendario_bloquea_fechas_invalidas(): void
    {
        $e = $this->crearEscenario();
        $this->actingAs($e['usuario']);
        DiaNoLaborable::create(['idCiclos_escolares' => $e['ciclo']->idCiclos_escolares, 'fecha' => '2026-11-20', 'motivo' => 'Prueba']);
        foreach (['2026-11-26' => 'futura', '2026-11-22' => 'domingo', '2026-11-20' => 'no laborable', '2026-08-20' => 'antes de inscripción/ciclo'] as $f => $caso) {
            $this->postJson('/api/asistencias/lote', $this->lote($e, $f, 'Presente'))->assertStatus(422);
        }
        $this->assertSame(0, Asistencia::count());
    }

    public function test_no_se_captura_para_alumno_inactivo(): void
    {
        $e = $this->crearEscenario();
        $e['inscripciones'][0]->alumno->update(['activo' => false]);
        $this->actingAs($e['usuario'])->postJson('/api/asistencias/lote', $this->lote($e, '2026-11-24', 'Presente'))->assertStatus(422);
    }

    public function test_justificar_cambia_estado_y_corregir_exige_confirmacion(): void
    {
        $e = $this->crearEscenario();
        $this->actingAs($e['usuario']);
        $this->postJson('/api/asistencias/lote', $this->lote($e, '2026-11-24', 'Ausente'))->assertOk();
        $as = Asistencia::first();
        $motivo = MotivoJustificacion::where('nombre', 'Enfermedad')->first();
        $datos = ['idAsistencias' => $as->idAsistencias, 'idMotivos_justificacion' => $motivo->idMotivos_justificacion, 'motivo' => 'Fiebre'];
        $this->postJson('/api/justificaciones', $datos)->assertStatus(201);
        $this->assertSame('Justificada', $as->fresh()->estado->nombre);
        $this->postJson('/api/justificaciones', $datos)->assertStatus(409);

        $this->postJson('/api/asistencias/lote', $this->lote($e, '2026-11-24', 'Presente'))->assertStatus(409);
        $this->assertSame(1, Justificacion::count());
        $this->postJson('/api/asistencias/lote', $this->lote($e, '2026-11-24', 'Presente', ['confirmar_cambio_justificada' => true]))->assertOk();
        $this->assertSame(0, Justificacion::count());
        $this->assertSame('Presente', $as->fresh()->estado->nombre);
    }

    public function test_no_se_justifica_un_presente(): void
    {
        $e = $this->crearEscenario();
        $this->actingAs($e['usuario']);
        $this->postJson('/api/asistencias/lote', $this->lote($e, '2026-11-24', 'Presente'))->assertOk();
        $motivo = MotivoJustificacion::first();
        $this->postJson('/api/justificaciones', ['idAsistencias' => Asistencia::first()->idAsistencias, 'idMotivos_justificacion' => $motivo->idMotivos_justificacion, 'motivo' => 'x'])
            ->assertStatus(422);
    }

    public function test_crud_catalogo_duplicados_y_eliminacion_restringida(): void
    {
        $e = $this->crearEscenario();
        $this->actingAs($this->crearUsuario('administrador'));
        $this->postJson('/api/aulas', ['nombre' => 'Nueva-T', 'capacidad' => 20])->assertStatus(201);
        $this->postJson('/api/aulas', ['nombre' => 'Nueva-T', 'capacidad' => 20])->assertStatus(422);
        $this->postJson('/api/aulas', ['nombre' => 'Mala-T', 'capacidad' => 0])->assertStatus(422);
        $this->postJson('/api/turnos', ['nombre' => 'Tx', 'hora_entrada' => '12:00', 'hora_salida' => '08:00'])->assertStatus(422);
        $this->deleteJson('/api/aulas/'.$e['aula']->idAulas)->assertStatus(409);
    }

    public function test_inscripcion_duplicada_capacidad_y_ciclo_del_grupo(): void
    {
        $e = $this->crearEscenario(2, 2);
        $this->actingAs($this->crearUsuario('administrador'));
        $tutor = $e['inscripciones'][0]->alumno->idTutores;
        $nuevo = $this->postJson('/api/alumnos', [
            'idTutores' => $tutor, 'CURP' => 'ZZZX999999HDFABC01', 'nombre' => 'Nuevo', 'ap_paterno' => 'Ficticio', 'fecha_nacimiento' => '2017-01-01',
        ])->assertStatus(201)->json('datos.idAlumnos');
        $this->postJson('/api/alumnos', [
            'idTutores' => $tutor, 'CURP' => 'ZZZX999999HDFABC01', 'nombre' => 'Dup', 'ap_paterno' => 'Ficticio', 'fecha_nacimiento' => '2017-01-01',
        ])->assertStatus(422);
        $datos = ['idAlumnos' => $nuevo, 'idGrupos' => $e['grupo']->idGrupos, 'numero_lista' => 3, 'fecha_inscripcion' => '2026-11-20'];
        $this->postJson('/api/inscripciones', $datos)->assertStatus(409)->assertJsonPath('correcto', false);
        $dup = ['idAlumnos' => $e['inscripciones'][0]->idAlumnos, 'numero_lista' => 9] + $datos;
        $this->postJson('/api/inscripciones', $dup)->assertStatus(409);
    }

    public function test_no_se_deja_sin_administrador_activo(): void
    {
        Usuario::where('rol', 'administrador')->where('activo', 1)->update(['activo' => 0]);
        $admin = $this->crearUsuario('administrador');
        $this->actingAs($admin)->putJson('/api/usuarios/'.$admin->idUsuarios, ['Usuario' => $admin->Usuario, 'rol' => 'administrador', 'activo' => false])->assertStatus(409);
    }

    public function test_reportes_porcentaje_y_sin_datos(): void
    {
        $e = $this->crearEscenario();
        $this->actingAs($e['usuario']);
        $url = '/api/reportes?periodo=rango&desde=2026-11-23&hasta=2026-11-25&idGrupos='.$e['grupo']->idGrupos;
        $this->getJson($url)->assertOk()->assertJsonPath('datos.totales.porcentaje_presentes', null);
        $this->postJson('/api/asistencias/lote', $this->lote($e, '2026-11-24', 'Presente'))->assertOk();
        $this->postJson('/api/asistencias/lote', $this->lote($e, '2026-11-25', 'Retardo'))->assertOk();
        $r = $this->getJson($url)->assertOk()->json('datos.totales');
        $this->assertEquals(50, $r['porcentaje_presentes']);
        $this->getJson('/api/dashboard')->assertOk();
    }

    public function test_rutas_api_inexistentes_devuelven_json(): void
    {
        $this->getJson('/api/no-existe')->assertStatus(404)->assertJsonPath('correcto', false);
    }
}
