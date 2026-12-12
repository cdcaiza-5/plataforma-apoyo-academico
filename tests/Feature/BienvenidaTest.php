<?php

namespace Tests\Feature;

use App\Enums\MotivoReporte;
use App\Models\Profesor;
use App\Models\Resena;
use App\Models\Sancion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BienvenidaTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_primeros_pasos_se_marcan_con_la_actividad_de_la_cuenta_y_desaparecen_al_completarlos(): void
    {
        $nuevo = User::factory()->create();
        $otra = Resena::factory()->paraProfesor(Profesor::factory()->create())->create();

        $this->comoUsuario($nuevo)->get(route('inicio'))->assertOk()
            ->assertSee('Primeros pasos')->assertSeeText('0 de 4 hechos')
            ->assertSee('data-paso="resena" data-hecho="0"', false)->assertSee(route('normas'));

        // Una reseña cuenta aunque después se borre.
        $propia = Resena::factory()->paraProfesor(Profesor::factory()->create())->create(['user_id' => $nuevo->id]);
        $propia->delete();
        $this->get(route('inicio'))->assertSeeText('1 de 4 hechos')->assertSee('data-paso="resena" data-hecho="1"', false);

        $this->postJson(route('reacciones.store', $otra), ['tipo' => 'util'])->assertOk();
        $this->postJson(route('favoritos.alternar'), ['tipo' => 'resena', 'id' => $otra->id])->assertOk();
        $this->get(route('inicio'))->assertSeeText('3 de 4 hechos')
            ->assertSee('data-paso="interaccion" data-hecho="1"', false)
            ->assertSee('data-paso="favorito" data-hecho="1"', false)
            ->assertSee('data-paso="foto" data-hecho="0"', false);

        $nuevo->forceFill(['foto_perfil' => 'perfiles/foto.png'])->save();
        $this->get(route('inicio'))->assertOk()->assertDontSee('Primeros pasos');
    }

    public function test_ocultar_los_primeros_pasos_es_permanente_y_conserva_la_fecha(): void
    {
        $nuevo = User::factory()->create();

        $this->comoUsuario($nuevo)->from(route('inicio'))->delete(route('perfil.bienvenida.ocultar'))
            ->assertRedirect(route('inicio'))->assertSessionHas('exito');
        $this->assertNotNull($nuevo->fresh()->bienvenida_oculta_en);

        // Sin travel(): el JWT se valida con el reloj real. Se fija una fecha anterior y se repite.
        $ayer = now()->subDay()->startOfSecond();
        $nuevo->forceFill(['bienvenida_oculta_en' => $ayer])->save();
        $this->delete(route('perfil.bienvenida.ocultar'))->assertRedirect();
        $this->assertTrue($nuevo->fresh()->bienvenida_oculta_en->equalTo($ayer));
        $this->get(route('inicio'))->assertOk()->assertDontSee('Primeros pasos');
    }

    public function test_administracion_cuentas_bloqueadas_y_visitantes_no_ven_los_primeros_pasos(): void
    {
        $admin = User::factory()->administrador()->create();
        $bloqueado = User::factory()->create();
        Sancion::factory()->bloqueo()->create(['user_id' => $bloqueado->id]);
        $advertido = User::factory()->create();
        Sancion::factory()->create(['user_id' => $advertido->id]);

        $this->comoUsuario($admin)->get(route('inicio'))->assertOk()->assertDontSee('Primeros pasos');
        $this->comoUsuario($bloqueado)->get(route('inicio'))->assertOk()->assertDontSee('Primeros pasos');
        $this->comoUsuario($advertido)->get(route('inicio'))->assertOk()->assertSee('Primeros pasos');
        $this->comoVisitante()->get(route('inicio'))->assertOk()->assertDontSee('Primeros pasos');

        $this->delete(route('perfil.bienvenida.ocultar'))->assertRedirect(route('login'));
    }

    public function test_las_normas_son_publicas_y_usan_los_motivos_y_plazos_de_moderacion(): void
    {
        $respuesta = $this->get(route('normas'))->assertOk()
            ->assertSee('Normas de la comunidad')
            ->assertSee('Administración sí puede ver')
            ->assertSee('durante '.Sancion::DIAS_ADVERTENCIA.' días')
            ->assertSee('De 1 día, 7 días o 30 días, o hasta que administración lo levante');

        foreach (MotivoReporte::cases() as $motivo) {
            $respuesta->assertSee('«'.$motivo->etiqueta().'»');
        }

        $this->get(route('inicio'))->assertSee(route('normas'));
    }
}
