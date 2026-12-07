<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\Aula;
use App\Models\Justificacion;
use App\Models\MotivoJustificacion;
use Tests\TestCase;

/** Interfaz Blade: las vistas usan los controladores de negocio, así que las reglas se comprueban de punta a punta. */
class WebInterfazTest extends TestCase
{
    public function test_invitado_va_al_login_y_el_login_funciona(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Control de asistencia');

        $this->crearUsuario('administrador', true, 'adm_web');
        $this->post('/login', ['Usuario' => 'adm_web', 'password' => 'mala'])->assertSessionHas('error');
        $this->post('/login', ['Usuario' => 'adm_web', 'password' => 'Clave12345'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Panel de inicio');
        $this->post('/logout')->assertRedirect();
        $this->app['auth']->forgetGuards();
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_maestro_no_entra_a_modulos_de_administracion(): void
    {
        $this->actingAs($this->crearUsuario('maestro'));
        foreach (['/usuarios', '/ciclos', '/aulas', '/inscripciones', '/aulas/create'] as $ruta) {
            $this->get($ruta)->assertForbidden();
        }
        $this->get('/dashboard')->assertOk();
    }

    public function test_crud_web_de_aulas_con_validacion(): void
    {
        $this->actingAs($this->crearUsuario('administrador'));
        $this->get('/aulas')->assertOk();
        $this->get('/aulas/create')->assertOk();
        $this->post('/aulas', ['nombre' => 'Web-T', 'capacidad' => 0])->assertSessionHasErrors('capacidad');
        $this->post('/aulas', ['nombre' => 'Web-T', 'capacidad' => 25])->assertRedirect('/aulas')->assertSessionHas('success');
        $aula = Aula::where('nombre', 'Web-T')->firstOrFail();
        $this->get('/aulas/'.$aula->idAulas.'/edit')->assertOk()->assertSee('Web-T');
        $this->put('/aulas/'.$aula->idAulas, ['nombre' => 'Web-T2', 'capacidad' => 30])->assertRedirect('/aulas');
        $this->assertSame('Web-T2', $aula->fresh()->nombre);
        $this->delete('/aulas/'.$aula->idAulas)->assertRedirect('/aulas');
        $this->assertNull(Aula::find($aula->idAulas));
    }

    public function test_pase_de_lista_y_justificacion_por_la_interfaz(): void
    {
        $e = $this->crearEscenario();
        $this->actingAs($e['usuario']);
        $this->get('/asistencias/pase?idGrupos='.$e['grupo']->idGrupos.'&fecha=2026-11-24')->assertOk()->assertSee('form-pase', false);

        $lote = ['idGrupos' => $e['grupo']->idGrupos, 'fecha' => '2026-11-24',
            'registros' => [['idInscripciones' => $e['inscripciones'][0]->idInscripciones, 'estado' => 'Ausente']]];
        $this->postJson('/asistencias/lote', $lote)->assertOk();
        $this->get('/historial?estado=Ausente')->assertOk()->assertSee('Ausente');

        $as = Asistencia::firstOrFail();
        $this->get('/justificaciones/create?idAsistencias='.$as->idAsistencias)->assertOk();
        $motivo = MotivoJustificacion::firstOrFail();
        $this->post('/justificaciones', ['idAsistencias' => $as->idAsistencias, 'idMotivos_justificacion' => $motivo->idMotivos_justificacion, 'motivo' => 'Fiebre'])
            ->assertRedirect('/justificaciones');
        $this->assertSame(1, Justificacion::count());
        $this->get('/justificaciones')->assertOk()->assertSee('Fiebre');

        $this->postJson('/asistencias/lote', $lote + [])->assertStatus(409);
    }

    public function test_reportes_en_pantalla_y_exportacion(): void
    {
        $e = $this->crearEscenario();
        $this->actingAs($e['usuario']);
        $this->postJson('/asistencias/lote', ['idGrupos' => $e['grupo']->idGrupos, 'fecha' => '2026-11-24',
            'registros' => [['idInscripciones' => $e['inscripciones'][0]->idInscripciones, 'estado' => 'Presente']]])->assertOk();
        $this->get('/reportes?periodo=mes&fecha=2026-11-24')->assertOk()->assertSee('100%');
        $this->get('/reportes?periodo=rango')->assertOk()->assertSee('rango de fechas');
        $this->get('/reportes/exportar?periodo=mes&fecha=2026-11-24&formato=xlsx')->assertOk();
        $this->get('/reportes/exportar?periodo=mes&fecha=2026-11-24&formato=pdf')->assertOk();
    }

    public function test_maestro_no_ve_el_grupo_de_otro(): void
    {
        $a = $this->crearEscenario(2, 30, 'A');
        $b = $this->crearEscenario(2, 30, 'B');
        $this->actingAs($a['usuario']);
        $this->get('/grupos/'.$a['grupo']->idGrupos)->assertOk();
        $this->get('/grupos/'.$b['grupo']->idGrupos)->assertForbidden();
    }

    public function test_formatos_de_nombres_telefonos_y_textos(): void
    {
        $this->actingAs($this->crearUsuario('administrador'));
        $valido = ['nombre' => "María-José D'Ávila", 'ap_paterno' => 'Núñez', 'telefono' => '5551234567'];

        foreach ([['nombre' => '553 54 53'], ['ap_paterno' => 'Pérez3'], ['nombre' => 'Ana@'], ['telefono' => '555-123-4567'], ['telefono' => '12345']] as $malo) {
            $campo = array_key_first($malo);
            $this->post('/tutores', array_merge($valido, $malo))->assertSessionHasErrors($campo);
        }
        $this->post('/tutores', $valido)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tutores', ['nombre' => "María-José D'Ávila", 'telefono' => '5551234567']);

        $this->post('/aulas', ['nombre' => 'Aula <b>1</b>', 'capacidad' => 20])->assertSessionHasErrors('nombre');
        $this->post('/aulas', ['nombre' => 'Aula 1-B', 'capacidad' => 20, 'descripcion' => '<script>x</script>'])->assertSessionHasErrors('descripcion');
        $this->post('/alumnos', ['nombre' => '53', 'ap_paterno' => '553', 'ap_materno' => '54', 'CURP' => 'ABC'])
            ->assertSessionHasErrors(['nombre', 'ap_paterno', 'ap_materno', 'CURP']);
    }

    public function test_pase_contrasena_y_filtros_rechazan_datos_invalidos(): void
    {
        $e = $this->crearEscenario();
        $this->actingAs($e['usuario']);
        $id = $e['inscripciones'][0]->idInscripciones;
        $base = ['idGrupos' => $e['grupo']->idGrupos, 'fecha' => '2026-11-24'];

        foreach (['<script>x</script>', str_repeat('a', 501)] as $obs) {
            $this->postJson('/asistencias/lote', $base + ['registros' => [['idInscripciones' => $id, 'estado' => 'Ausente', 'observacion' => $obs]]])
                ->assertStatus(422)->assertJsonValidationErrors('registros.0.observacion');
        }
        $this->postJson('/asistencias/lote', ['fecha' => 'zzz', 'idGrupos' => 'abc', 'registros' => []])
            ->assertStatus(422)->assertJsonValidationErrors(['fecha', 'idGrupos', 'registros']);
        $this->postJson('/asistencias/lote', $base + ['registros' => [['idInscripciones' => $id, 'estado' => 'Otro']]])
            ->assertStatus(422)->assertJsonValidationErrors('registros.0.estado');

        $this->actingAs($this->crearUsuario('administrador'));
        $u = $this->crearUsuario('maestro');
        foreach (['', 'abc', str_repeat('a', 200)] as $pass) {
            $this->put('/usuarios/'.$u->idUsuarios.'/contrasena', ['password' => $pass])->assertSessionHasErrors('password');
        }
        $this->get('/reportes?desde=abc&hasta=zzz&periodo=zzz&idGrupos=abc')->assertRedirect()
            ->assertSessionHasErrors(['periodo', 'desde', 'hasta', 'idGrupos']);
        $this->get('/historial?buscar='.urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
