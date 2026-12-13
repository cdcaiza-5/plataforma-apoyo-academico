<?php

namespace Tests\Feature;

use App\Events\ComentarioPublicado;
use App\Events\ReaccionesActualizadas;
use App\Models\Comentario;
use App\Models\Favorito;
use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Reaccion;
use App\Models\Recurso;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class InteraccionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_estudiante_tiene_como_maximo_una_reaccion_por_resena(): void
    {
        Event::fake([ReaccionesActualizadas::class]);
        $resena = Resena::factory()->create();
        $api = $this->conBearer(User::factory()->create());

        $api->putJson("/api/resenas/{$resena->id}/reaccion", ['tipo' => 'util'])
            ->assertOk()->assertJsonPath('mia', 'util')->assertJsonPath('conteos.util', 1);

        // Cambiar de tipo reemplaza la reacción anterior.
        $api->putJson("/api/resenas/{$resena->id}/reaccion", ['tipo' => 'me_encanta'])
            ->assertOk()->assertJsonPath('mia', 'me_encanta')
            ->assertJsonPath('conteos.util', 0)->assertJsonPath('conteos.me_encanta', 1);

        // Repetir la misma la retira (alternar).
        $api->putJson("/api/resenas/{$resena->id}/reaccion", ['tipo' => 'me_encanta'])
            ->assertOk()->assertJsonPath('mia', null)->assertJsonPath('conteos.me_encanta', 0);

        $this->assertSame(0, Reaccion::count());
        Event::assertDispatched(ReaccionesActualizadas::class, 3);
    }

    public function test_la_reaccion_desde_el_navegador_responde_json_para_fetch(): void
    {
        $resena = Resena::factory()->create();
        $usuario = User::factory()->create();

        $this->comoUsuario($usuario)->postJson("/resenas/{$resena->id}/reaccion", ['tipo' => 'divertido'])
            ->assertOk()->assertJsonPath('conteos.divertido', 1);
        $this->comoUsuario($usuario)->postJson("/resenas/{$resena->id}/reaccion", ['tipo' => 'enojo'])
            ->assertJsonValidationErrors('tipo');

        $this->assertSame(1, Reaccion::count());
    }

    public function test_comentar_difunde_el_comentario_y_solo_el_autor_lo_elimina(): void
    {
        Event::fake([ComentarioPublicado::class]);
        $resena = Resena::factory()->create();
        $autor = User::factory()->create();

        $id = $this->conBearer($autor)->postJson("/api/resenas/{$resena->id}/comentarios", ['texto' => 'Totalmente de acuerdo.'])
            ->assertCreated()->json('data.id');
        Event::assertDispatched(ComentarioPublicado::class, fn ($e) => $e->comentarioId === $id);

        $this->conBearer(User::factory()->create())->deleteJson("/api/comentarios/{$id}")->assertForbidden();
        $this->conBearer($autor)->deleteJson("/api/comentarios/{$id}")->assertNoContent();
        $this->assertSoftDeleted(Comentario::withTrashed()->find($id));
    }

    public function test_no_se_puede_comentar_ni_reaccionar_en_una_resena_eliminada(): void
    {
        $resena = Resena::factory()->create();
        $resena->delete();
        $api = $this->conBearer(User::factory()->create());

        $api->postJson("/api/resenas/{$resena->id}/comentarios", ['texto' => 'Hola'])->assertNotFound();
        $api->putJson("/api/resenas/{$resena->id}/reaccion", ['tipo' => 'util'])->assertNotFound();
    }

    public function test_favoritos_se_alternan_y_no_se_duplican(): void
    {
        $usuario = User::factory()->create();
        $resena = Resena::factory()->create();
        $recurso = Recurso::factory()->create();
        $web = $this->comoUsuario($usuario);

        $web->postJson('/favoritos', ['tipo' => 'resena', 'id' => $resena->id])->assertJsonPath('guardado', true);
        $web->postJson('/favoritos', ['tipo' => 'recurso', 'id' => $recurso->id])->assertJsonPath('guardado', true);
        $this->assertSame(2, Favorito::where('user_id', $usuario->id)->count());

        $web->postJson('/favoritos', ['tipo' => 'resena', 'id' => $resena->id])->assertJsonPath('guardado', false);
        $this->assertSame(1, Favorito::where('user_id', $usuario->id)->count());

        $this->get('/perfil/favoritos')->assertOk()->assertSee($recurso->titulo);
    }

    public function test_reportes_propios_o_duplicados_son_rechazados(): void
    {
        $autor = User::factory()->create();
        $resena = Resena::factory()->create(['user_id' => $autor->id]);
        $otro = User::factory()->create();
        $datos = ['tipo' => 'resena', 'id' => $resena->id, 'motivo' => 'ofensivo'];

        $this->comoUsuario($autor)->post('/reportes', $datos)->assertSessionHas('error');
        $this->assertDatabaseCount('reportes', 0);

        $this->comoUsuario($otro)->post('/reportes', $datos)->assertSessionHas('exito');
        $this->comoUsuario($otro)->post('/reportes', $datos)->assertSessionHas('error');
        $this->assertDatabaseCount('reportes', 1);
    }

    public function test_el_historial_solo_muestra_lo_propio(): void
    {
        $usuario = User::factory()->create();
        Resena::factory()->create(['user_id' => $usuario->id, 'texto' => 'Mi propia reseña sobre el curso.']);
        Resena::factory()->create(['texto' => 'Reseña escrita por otra persona.']);

        $this->comoUsuario($usuario)->get('/perfil/historial')->assertOk()
            ->assertSee('Mi propia reseña sobre el curso.')
            ->assertDontSee('Reseña escrita por otra persona.');
    }

    public function test_comentarios_y_reacciones_de_una_resena_de_profesor_en_materia_llegan_a_las_dos_fichas(): void
    {
        Event::fake([ComentarioPublicado::class, ReaccionesActualizadas::class]);
        $materia = Materia::factory()->create();
        $profesor = Profesor::factory()->create();
        $resena = Resena::factory()->paraMateria($materia)->create(['profesor_id' => $profesor->id]);
        $api = $this->conBearer(User::factory()->create());

        $api->postJson("/api/resenas/{$resena->id}/comentarios", ['texto' => 'Coincido con la reseña.'])->assertCreated();
        $api->putJson("/api/resenas/{$resena->id}/reaccion", ['tipo' => 'util'])->assertOk();

        foreach ([ComentarioPublicado::class, ReaccionesActualizadas::class] as $evento) {
            Event::assertDispatched($evento, fn ($e) => $e->canal === "materia.{$materia->id}");
            Event::assertDispatched($evento, fn ($e) => $e->canal === "profesor.{$profesor->id}");
        }
    }
}
