<?php

namespace Tests\Feature;

use App\Events\CalificacionActualizada;
use App\Events\ResenaPublicada;
use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ResenasTest extends TestCase
{
    use RefreshDatabase;

    private function publicar(User $autor, Profesor|Materia $objetivo, int $calificacion, bool $anonima = false)
    {
        return $this->comoUsuario($autor)->post('/resenas', [
            'objetivo' => $objetivo->tipo().'-'.$objetivo->id,
            'texto' => 'Explica con claridad y las evaluaciones son justas.',
            'calificacion' => $calificacion,
            'anonima' => $anonima ? '1' : '0',
        ]);
    }

    public function test_publicar_recalcula_el_promedio_y_difunde_eventos(): void
    {
        Event::fake([ResenaPublicada::class, CalificacionActualizada::class]);
        $profesor = Profesor::factory()->create();

        $this->publicar(User::factory()->create(), $profesor, 5)->assertSessionHas('exito');
        $this->publicar(User::factory()->create(), $profesor, 2)->assertSessionHas('exito');

        $profesor->refresh();
        $this->assertSame(2, $profesor->total_resenas);
        $this->assertEqualsWithDelta(3.5, $profesor->promedio, 0.001);

        Event::assertDispatched(ResenaPublicada::class, 2);
        Event::assertDispatched(CalificacionActualizada::class, fn ($e) => $e->canal === "profesor.{$profesor->id}" && $e->total === 2);
    }

    public function test_web_y_api_permiten_calificar_sin_texto(): void
    {
        $profesor = Profesor::factory()->create();
        $autor = User::factory()->create();
        $this->comoUsuario($autor)->post('/resenas', [
            'objetivo' => "profesor-{$profesor->id}", 'calificacion' => 5,
        ])->assertSessionHas('exito');
        $resena = Resena::sole();
        $this->assertNull($resena->texto);
        $this->get(route('resenas.show', $resena))->assertOk();
        $this->put(route('resenas.update', $resena), ['calificacion' => 3])->assertSessionHas('exito');

        $this->conBearer(User::factory()->create())->postJson('/api/resenas', [
            'tipo' => 'profesor', 'objetivo_id' => $profesor->id, 'calificacion' => 5,
        ])->assertCreated()->assertJsonPath('data.texto', null);
        $this->assertEqualsWithDelta(4.0, $profesor->fresh()->promedio, 0.001);
    }

    public function test_editar_y_eliminar_mantienen_el_promedio_consistente(): void
    {
        $autor = User::factory()->create();
        $materia = Materia::factory()->create();
        $this->publicar($autor, $materia, 4);
        $this->publicar(User::factory()->create(), $materia, 2);
        $resena = Resena::where('user_id', $autor->id)->firstOrFail();

        $this->comoUsuario($autor)->put("/resenas/{$resena->id}", [
            'texto' => 'Cambié de opinión después del examen final.',
            'calificacion' => 1,
        ])->assertSessionHas('exito');
        $this->assertEqualsWithDelta(1.5, $materia->refresh()->promedio, 0.001);

        $this->comoUsuario($autor)->delete("/resenas/{$resena->id}")->assertSessionHas('exito');
        $materia->refresh();
        $this->assertSame(1, $materia->total_resenas);
        $this->assertEqualsWithDelta(2.0, $materia->promedio, 0.001);
        $this->assertSoftDeleted($resena);

        $this->artisan('resenas:recalcular')->expectsOutput('Promedios corregidos: 0')->assertSuccessful();
    }

    public function test_solo_el_autor_puede_editar_o_eliminar_su_resena(): void
    {
        $resena = Resena::factory()->create();
        $intruso = User::factory()->create();

        $this->conBearer($intruso)->putJson("/api/resenas/{$resena->id}", ['texto' => 'Texto cambiado por otra persona.', 'calificacion' => 1])
            ->assertForbidden();
        $this->conBearer($intruso)->deleteJson("/api/resenas/{$resena->id}")->assertForbidden();

        $this->assertNotSoftDeleted($resena);
    }

    public function test_no_se_puede_resenar_un_profesor_inactivo(): void
    {
        $profesor = Profesor::factory()->inactivo()->create();

        $this->conBearer(User::factory()->create())->postJson('/api/resenas', [
            'tipo' => 'profesor', 'objetivo_id' => $profesor->id,
            'texto' => 'Una reseña que no debería guardarse.', 'calificacion' => 3,
        ])->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'desactivado'));

        $this->assertDatabaseCount('resenas', 0);
    }

    public function test_valida_calificacion_y_longitud_del_texto(): void
    {
        $profesor = Profesor::factory()->create();
        $api = $this->conBearer(User::factory()->create());

        $api->postJson('/api/resenas', ['tipo' => 'profesor', 'objetivo_id' => $profesor->id, 'texto' => 'Correcto y suficiente.', 'calificacion' => 6])
            ->assertJsonValidationErrors('calificacion');
        $api->postJson('/api/resenas', ['tipo' => 'profesor', 'objetivo_id' => $profesor->id, 'texto' => 'corto', 'calificacion' => 4])
            ->assertJsonValidationErrors('texto');

        $this->assertDatabaseCount('resenas', 0);
    }

    public function test_una_resena_anonima_no_revela_al_autor_en_ninguna_salida(): void
    {
        Event::fake([ResenaPublicada::class]);
        $autor = User::factory()->create(['name' => 'identidad.secreta']);
        $profesor = Profesor::factory()->create();

        $this->publicar($autor, $profesor, 4, anonima: true)->assertSessionHas('exito');
        $resena = Resena::firstOrFail();
        $this->assertSame($autor->id, $resena->user_id, 'La relación con el autor se conserva internamente.');

        // HTML público de la ficha.
        $this->comoVisitante()->get($profesor->urlFicha())->assertOk()
            ->assertSee('Estudiante anónimo')
            ->assertDontSee('identidad.secreta');

        // API JSON.
        $this->comoVisitante()->getJson("/api/profesores/{$profesor->id}/resenas")->assertOk()
            ->assertJsonPath('data.0.autor', 'Estudiante anónimo')
            ->assertJsonMissing(['autor' => 'identidad.secreta'])
            ->assertDontSee('"user_id"', false);

        // Evento difundido por WebSocket.
        Event::assertDispatched(ResenaPublicada::class, fn ($e) => $e->autor === 'Estudiante anónimo');

        // El autor sí puede gestionarla.
        $this->conBearer($autor)->getJson("/api/profesores/{$profesor->id}/resenas")
            ->assertJsonPath('data.0.es_mia', true);
    }

    public function test_la_falla_del_nodo_de_websockets_no_impide_publicar(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.options.host' => 'nodo-caido.invalid']);
        $profesor = Profesor::factory()->create();

        $this->publicar(User::factory()->create(), $profesor, 5)->assertSessionHas('exito');

        $this->assertSame(1, $profesor->refresh()->total_resenas);
    }

    public function test_el_orden_de_las_resenas_se_puede_elegir(): void
    {
        $profesor = Profesor::factory()->create();
        Resena::factory()->paraProfesor($profesor)->create(['calificacion' => 2, 'texto' => 'Reseña con dos estrellas.', 'created_at' => now()->subDay()]);
        Resena::factory()->paraProfesor($profesor)->create(['calificacion' => 5, 'texto' => 'Reseña con cinco estrellas.', 'created_at' => now()->subDays(3)]);

        $this->get($profesor->urlFicha().'?orden=mayor')->assertSeeInOrder(['Reseña con cinco estrellas.', 'Reseña con dos estrellas.']);
        $this->get($profesor->urlFicha().'?orden=menor')->assertSeeInOrder(['Reseña con dos estrellas.', 'Reseña con cinco estrellas.']);
        $this->get($profesor->urlFicha())->assertSeeInOrder(['Reseña con dos estrellas.', 'Reseña con cinco estrellas.']);
    }
}
