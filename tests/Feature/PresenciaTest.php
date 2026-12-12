<?php

namespace Tests\Feature;

use App\Models\Comentario;
use App\Models\Reporte;
use App\Models\Resena;
use App\Models\Sancion;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresenciaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_directorio_solo_muestra_sesiones_vigentes_y_cuentas_activas(): void
    {
        $lector = User::factory()->create();
        $autor = User::factory()->create();
        $bloqueado = User::factory()->create();

        $this->get(route('presencia.index'))->assertRedirect(route('login'));
        $this->comoUsuario($autor)->postJson(route('presencia.actualizar'))->assertOk();
        $this->comoUsuario($bloqueado)->postJson(route('presencia.actualizar'))->assertOk();
        Sancion::factory()->bloqueo()->create(['user_id' => $bloqueado->id]);

        $this->comoUsuario($lector)->get(route('presencia.index'))->assertOk()
            ->assertSee($autor->name)->assertDontSee($autor->email)->assertDontSee($bloqueado->name);

        $this->travel(91)->seconds();
        $this->get(route('presencia.index'))->assertOk()->assertDontSee($autor->name);
    }

    public function test_cerrar_una_sesion_conserva_la_presencia_de_la_otra(): void
    {
        $autor = User::factory()->create();
        $lector = User::factory()->create();
        $cookie = config('jwt.cookie');
        $primero = app(JwtService::class)->emitir($autor);
        $segundo = app(JwtService::class)->emitir($autor);

        foreach ([$primero, $segundo] as $token) {
            $this->withCredentials()->withUnencryptedCookie($cookie, $token)
                ->postJson(route('presencia.actualizar'))->assertOk();
        }

        $this->withUnencryptedCookie($cookie, $primero)->post(route('logout'))->assertRedirect();
        $this->comoUsuario($lector)->get(route('presencia.index'))->assertSee($autor->name);
        $this->withUnencryptedCookie($cookie, $segundo)->post(route('logout'))->assertRedirect();
        $this->comoUsuario($lector)->get(route('presencia.index'))->assertDontSee($autor->name);
    }

    public function test_un_comentario_anonimo_oculta_presencia_e_identidad_fuera_de_moderacion(): void
    {
        $autor = User::factory()->create(['name' => 'autor.privado']);
        $resena = Resena::factory()->create();
        $lector = User::factory()->create();
        $admin = User::factory()->administrador()->create();

        $this->conBearer($autor)->postJson("/api/resenas/{$resena->id}/comentarios", [
            'texto' => 'Comentario de prueba anónimo', 'anonimo' => true,
        ])->assertCreated()->assertJsonPath('data.autor', Resena::NOMBRE_ANONIMO)
            ->assertDontSee($autor->name);
        $anonimo = Comentario::sole();
        $publico = Comentario::factory()->for($autor, 'autor')->create();

        $this->comoUsuario($autor)->postJson(route('presencia.actualizar'))->assertOk();
        $this->comoUsuario($lector)->get(route('resenas.show', $resena))->assertOk()
            ->assertSee('Comentario de prueba anónimo')->assertDontSee($autor->name)
            ->assertDontSee('data-presencia-comentario="'.$anonimo->id.'"', false);
        $desconectado = Comentario::factory()->create(['resena_id' => $publico->resena_id]);
        $this->get(route('resenas.show', $publico->resena_id))
            ->assertSee('data-presencia-comentario="'.$publico->id.'" class="font-medium text-marca-700">● En línea', false)
            ->assertSee('data-presencia-comentario="'.$desconectado->id.'" class="font-medium text-stone-500">● Offline', false);
        $this->get($publico->resena->objetivo()->urlFicha())
            ->assertSee('data-presencia-comentario="'.$publico->id.'" class="font-medium text-marca-700">● En línea', false)
            ->assertSee('data-presencia-comentario="'.$desconectado->id.'" class="font-medium text-stone-500">● Offline', false);
        $this->postJson(route('presencia.actualizar'), ['comentarios' => [$anonimo->id, $publico->id]])
            ->assertExactJson(['en_linea' => [$publico->id]]);

        $this->post(route('reportes.store'), ['tipo' => 'comentario', 'id' => $anonimo->id, 'motivo' => 'ofensivo'])
            ->assertSessionHas('exito');
        $reporte = Reporte::sole();
        $this->get(route('admin.reportes.show', $reporte))->assertForbidden();
        $this->comoUsuario($admin)->get(route('admin.reportes.show', $reporte))
            ->assertOk()->assertSee('Cuenta del autor')->assertSee($autor->name);
        $this->post(route('admin.reportes.resolver', $reporte), [
            'decision' => 'conservado', 'sancion' => 'advertencia', 'motivo' => 'Por favor, respeta las reglas de la comunidad.',
        ])->assertSessionHas('exito');
        $this->assertNotNull($autor->fresh()->advertenciaVigente());
    }
}
