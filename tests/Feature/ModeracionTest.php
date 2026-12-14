<?php

namespace Tests\Feature;

use App\Enums\DuracionBloqueo;
use App\Enums\MotivoReporte;
use App\Models\Comentario;
use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Reporte;
use App\Models\Resena;
use App\Models\Sancion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModeracionTest extends TestCase
{
    use RefreshDatabase;

    private function reportar(Resena|Comentario $contenido, ?User $reportante = null): Reporte
    {
        $reporte = new Reporte(['motivo' => MotivoReporte::Ofensivo]);
        $reporte->forceFill([
            'user_id' => ($reportante ?? User::factory()->create())->id,
            $contenido instanceof Resena ? 'resena_id' : 'comentario_id' => $contenido->id,
            'estado' => 'pendiente',
        ])->save();

        return $reporte;
    }

    /**
     * Simula que pasaron $dias desde la sanción. No se usa travel(): la firma
     * del JWT se valida con el reloj real y un token «del futuro» se rechaza.
     */
    private function envejecer(Sancion $sancion, int $dias): void
    {
        $sancion->forceFill([
            'created_at' => $sancion->created_at->subDays($dias),
            'vence_en' => $sancion->vence_en?->subDays($dias),
        ])->save();
    }

    public function test_un_estudiante_no_accede_a_la_administracion(): void
    {
        $estudiante = User::factory()->create();

        $this->comoUsuario($estudiante)->get('/admin')->assertForbidden();
        $this->comoUsuario($estudiante)->get('/admin/reportes')->assertForbidden();
        $this->conBearer($estudiante)->getJson('/api/admin/reportes')->assertForbidden();

        $this->comoUsuario(User::factory()->administrador()->create())->get('/admin')->assertOk();
    }

    public function test_el_panel_muestra_moderacion_y_accesos_al_catalogo(): void
    {
        $this->comoUsuario(User::factory()->administrador()->create())->get('/admin')
            ->assertOk()
            ->assertSee(route('admin.reportes.index'))
            ->assertSee(route('admin.usuarios.index'))
            ->assertSee(route('admin.profesores.index'))
            ->assertSee(route('admin.materias.index'))
            ->assertSee(route('admin.profesores.create'))
            ->assertSee(route('admin.materias.create'));
    }

    public function test_el_rol_se_lee_de_la_base_y_no_solo_del_token(): void
    {
        // Un token emitido cuando era administrador deja de abrir el panel si se le quita el rol.
        $usuario = User::factory()->administrador()->create();
        $this->comoUsuario($usuario);
        $usuario->forceFill(['rol' => 'estudiante'])->save();

        $this->get('/admin')->assertForbidden();
    }

    public function test_retirar_una_resena_reportada_recalcula_y_cierra_todos_sus_reportes(): void
    {
        $admin = User::factory()->administrador()->create();
        $profesor = Profesor::factory()->create();
        $buena = Resena::factory()->paraProfesor($profesor)->create(['calificacion' => 5]);
        $mala = Resena::factory()->paraProfesor($profesor)->create(['calificacion' => 1]);
        $profesor->recalcularPromedio();
        $this->assertEqualsWithDelta(3.0, $profesor->promedio, 0.001);

        $primero = $this->reportar($mala);
        $segundo = $this->reportar($mala);
        $otroContenido = $this->reportar($buena);

        $this->comoUsuario($admin)->post("/admin/reportes/{$primero->id}/resolver", ['decision' => 'retirado'])
            ->assertRedirect(route('admin.reportes.index'))
            ->assertSessionHas('exito', fn ($m) => str_contains($m, '2 reportes'));

        $mala = Resena::withTrashed()->find($mala->id);
        $this->assertTrue($mala->trashed());
        $this->assertTrue($mala->retirada_por_moderacion);

        $profesor->refresh();
        $this->assertSame(1, $profesor->total_resenas);
        $this->assertEqualsWithDelta(5.0, $profesor->promedio, 0.001);

        foreach ([$primero, $segundo] as $reporte) {
            $reporte->refresh();
            $this->assertSame('resuelto', $reporte->estado->value);
            $this->assertSame('retirado', $reporte->decision->value);
            $this->assertSame($admin->id, $reporte->resuelto_por);
        }
        $this->assertTrue($otroContenido->refresh()->estaPendiente());

        // El autor ve en su historial que fue retirada.
        $this->comoUsuario($mala->autor)->get('/perfil/historial')->assertSee('Retirada por moderación');
    }

    public function test_un_reporte_no_se_resuelve_dos_veces(): void
    {
        $admin = User::factory()->administrador()->create();
        $reporte = $this->reportar(Resena::factory()->create());

        $this->comoUsuario($admin)->post("/admin/reportes/{$reporte->id}/resolver", ['decision' => 'conservado'])->assertSessionHas('exito');
        $this->comoUsuario($admin)->post("/admin/reportes/{$reporte->id}/resolver", ['decision' => 'retirado'])->assertSessionHas('error');

        $this->assertSame('conservado', $reporte->refresh()->decision->value);
        $this->assertNotSoftDeleted(Resena::find($reporte->resena_id));
    }

    public function test_se_puede_retirar_y_bloquear_sin_advertencia_previa_y_el_bloqueo_vence_solo(): void
    {
        $admin = User::factory()->administrador()->create();
        $autor = User::factory()->create();
        $resena = Resena::factory()->for($autor, 'autor')->create();
        $reporte = $this->reportar($resena);

        $this->comoUsuario($admin)->post(route('admin.reportes.resolver', $reporte), [
            'decision' => 'retirado', 'sancion' => 'bloqueo', 'duracion' => '7', 'motivo' => 'Insultos a otro estudiante.',
        ])->assertSessionHas('exito', fn ($m) => str_contains($m, 'Contenido retirado y cuenta bloqueada (7 días)'));

        $this->assertSoftDeleted($resena);
        $this->assertSame('retirado', $reporte->refresh()->decision->value);
        $sancion = Sancion::sole();
        $this->assertSame([$autor->id, $admin->id, $reporte->id], [$sancion->user_id, $sancion->impuesta_por, $sancion->reporte_id]);
        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, $sancion->vence_en->timestamp, 60);

        // Puede consultar y ve el motivo con la fecha de fin, pero no las acciones que se le rechazarían.
        $this->comoUsuario($autor)->get(route('perfil'))->assertOk()
            ->assertSee('Tu cuenta está bloqueada hasta el')->assertSee('Insultos a otro estudiante.')
            ->assertDontSee('Escribir reseña')->assertDontSee('Usuarios en línea');
        $this->get(Resena::factory()->create()->objetivo()->urlFicha())->assertOk()
            ->assertDontSee('Escribir reseña')->assertDontSee('data-reaccion=', false)->assertDontSee('Inicia sesión');
        $this->get(route('chat.index'))->assertForbidden();
        $this->conBearer($autor)->getJson('/api/auth/yo')->assertForbidden();

        $this->envejecer($sancion, 8);
        $this->comoUsuario($autor)->get(route('chat.index'))->assertOk()->assertDontSee('Insultos a otro estudiante.');
        $this->assertFalse($autor->fresh()->estaBloqueado());
    }

    public function test_la_advertencia_no_restringe_y_deja_de_mostrarse_a_los_treinta_dias(): void
    {
        $admin = User::factory()->administrador()->create();
        $autor = User::factory()->create();
        $comentario = Comentario::factory()->for($autor, 'autor')->create();

        $this->comoUsuario($admin)->post(route('admin.reportes.resolver', $this->reportar($comentario)), [
            'decision' => 'conservado', 'sancion' => 'advertencia', 'duracion' => '30', 'motivo' => 'Cuida el tono de tus comentarios.',
        ])->assertSessionHas('exito', fn ($m) => str_contains($m, 'Contenido conservado y advertencia enviada'));

        $this->assertNotSoftDeleted($comentario);
        $sancion = Sancion::sole();
        $this->assertEqualsWithDelta(now()->addDays(Sancion::DIAS_ADVERTENCIA)->timestamp, $sancion->vence_en->timestamp, 60);
        $this->comoUsuario($autor)->get(route('chat.index'))->assertOk()
            ->assertSee('Advertencia de moderación')->assertSee('Cuida el tono de tus comentarios.');

        $this->envejecer($sancion, Sancion::DIAS_ADVERTENCIA + 1);
        $this->comoUsuario($autor)->get(route('chat.index'))->assertOk()->assertDontSee('Cuida el tono de tus comentarios.');
    }

    public function test_una_sancion_exige_motivo_y_duracion_y_no_aplica_a_administradores(): void
    {
        $admin = User::factory()->administrador()->create();
        $reporte = $this->reportar(Resena::factory()->create());
        $resolver = route('admin.reportes.resolver', $reporte);

        $this->comoUsuario($admin)->post($resolver, ['decision' => 'conservado', 'sancion' => 'bloqueo', 'duracion' => '7', 'motivo' => '   '])
            ->assertSessionHasErrors('motivo');
        $this->post($resolver, ['decision' => 'conservado', 'sancion' => 'bloqueo', 'motivo' => 'Spam repetido.'])
            ->assertSessionHasErrors('duracion');
        $this->assertTrue($reporte->refresh()->estaPendiente());

        $deAdministracion = $this->reportar(Resena::factory()->for(User::factory()->administrador(), 'autor')->create());
        $this->post(route('admin.reportes.resolver', $deAdministracion), [
            'decision' => 'conservado', 'sancion' => 'advertencia', 'motivo' => 'No aplica.',
        ])->assertSessionHas('error');
        $this->assertTrue($deAdministracion->refresh()->estaPendiente());
        $this->assertSame(0, Sancion::count());
    }

    public function test_administracion_levanta_bloqueos_y_advertencias_por_separado(): void
    {
        $admin = User::factory()->administrador()->create();
        $autor = User::factory()->create();
        $advertencia = Sancion::factory()->create(['user_id' => $autor->id, 'motivo' => 'Primer aviso por lenguaje ofensivo.']);
        $bloqueo = Sancion::factory()->bloqueo(DuracionBloqueo::Indefinida)->create(['user_id' => $autor->id, 'motivo' => 'Amenazas en el chat.']);

        $this->comoUsuario($admin)->get(route('admin.usuarios.index'))->assertOk()
            ->assertSee('Bloqueada')->assertSee('Hasta que se levante')->assertSee('Advertida')->assertSee('Amenazas en el chat.');
        $this->comoUsuario(User::factory()->create())->delete(route('admin.usuarios.desbloquear', $autor))->assertForbidden();

        $this->comoUsuario($admin)->delete(route('admin.usuarios.desbloquear', $autor))->assertSessionHas('exito');
        $this->assertSame($admin->id, $bloqueo->refresh()->levantada_por);
        $autor = $autor->fresh();
        $this->assertFalse($autor->estaBloqueado());
        $this->assertTrue($autor->advertenciaVigente()?->is($advertencia));
        $this->comoUsuario($autor)->get(route('chat.index'))->assertOk()->assertSee('Primer aviso por lenguaje ofensivo.');

        $this->comoUsuario($admin)->delete(route('admin.usuarios.desbloquear', $autor))
            ->assertSessionHas('error', 'La cuenta no tiene un bloqueo vigente');
        $this->delete(route('admin.usuarios.advertencia.quitar', $autor))->assertSessionHas('exito');
        $this->assertNull($autor->fresh()->advertenciaVigente());

        // El historial conserva las sanciones levantadas para la próxima decisión.
        $this->get(route('admin.reportes.show', $this->reportar(Resena::factory()->for($autor, 'autor')->create())))->assertOk()
            ->assertSee('Sanciones de '.$autor->name)->assertSee('Amenazas en el chat.')->assertSee('Levantada');
    }

    public function test_retirar_un_comentario_lo_oculta_de_la_ficha(): void
    {
        $admin = User::factory()->administrador()->create();
        $resena = Resena::factory()->create();
        $comentario = Comentario::factory()->create(['resena_id' => $resena->id, 'texto' => 'Comentario inapropiado de prueba.']);
        $ficha = $resena->objetivo()->urlFicha();

        $this->get($ficha)->assertSee('Comentario inapropiado de prueba.');
        $this->comoUsuario($admin)->delete("/admin/comentarios/{$comentario->id}")->assertSessionHas('exito');
        $this->comoVisitante()->get($ficha)->assertDontSee('Comentario inapropiado de prueba.');
        $this->assertTrue(Comentario::withTrashed()->find($comentario->id)->retirado_por_moderacion);
    }

    public function test_el_catalogo_no_admite_nombres_duplicados_sin_importar_mayusculas(): void
    {
        $admin = User::factory()->administrador()->create();
        Profesor::factory()->create(['nombre' => 'Ing. Ana Torres']);
        Materia::factory()->create(['nombre' => 'Base de Datos']);

        $this->comoUsuario($admin)->post('/admin/profesores', ['nombre' => 'ing. ana torres'])->assertSessionHas('error');
        $this->comoUsuario($admin)->post('/admin/materias', ['nombre' => 'BASE DE DATOS'])->assertSessionHas('error');
        $this->assertSame(1, Profesor::count());
        $this->assertSame(1, Materia::count());

        $this->comoUsuario($admin)->post('/admin/profesores', ['nombre' => 'Dra. Paula Vega'])->assertRedirect(route('admin.profesores.index'));
        $this->assertSame(2, Profesor::count());
    }

    public function test_desactivar_un_profesor_conserva_sus_resenas_y_bloquea_las_nuevas(): void
    {
        $admin = User::factory()->administrador()->create();
        $estudiante = User::factory()->create();
        $profesor = Profesor::factory()->create(['nombre' => 'Mgtr. Carlos Ruiz']);
        Resena::factory()->paraProfesor($profesor)->count(2)->create();

        $this->comoUsuario($admin)->patch("/admin/profesores/{$profesor->id}/estado")->assertSessionHas('exito');

        $this->assertFalse($profesor->refresh()->activo);
        $this->assertSame(2, $profesor->resenas()->count());

        // Los datos históricos se siguen consultando, marcados como inactivos…
        $this->comoVisitante()->get($profesor->urlFicha())->assertOk()->assertSee('Registro desactivado');

        // …pero ya no se ofrece ni se acepta para nuevas reseñas.
        $this->comoUsuario($estudiante)->get('/resenas/crear')->assertOk()->assertDontSee('Mgtr. Carlos Ruiz');
        $this->comoUsuario($estudiante)->post('/resenas', [
            'objetivo' => "profesor-{$profesor->id}", 'texto' => 'Intento reseñar a un docente inactivo.', 'calificacion' => 4,
        ])->assertSessionHas('error');
        $this->assertSame(2, $profesor->resenas()->count());
    }
}
