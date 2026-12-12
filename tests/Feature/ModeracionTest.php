<?php

namespace Tests\Feature;

use App\Enums\MotivoReporte;
use App\Models\Comentario;
use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Reporte;
use App\Models\Resena;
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

    public function test_un_estudiante_no_accede_a_la_administracion(): void
    {
        $estudiante = User::factory()->create();

        $this->comoUsuario($estudiante)->get('/admin')->assertForbidden();
        $this->comoUsuario($estudiante)->get('/admin/reportes')->assertForbidden();
        $this->conBearer($estudiante)->getJson('/api/admin/reportes')->assertForbidden();

        $this->comoUsuario(User::factory()->administrador()->create())->get('/admin')->assertOk();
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

    public function test_los_reportes_de_resenas_permiten_advertir_y_luego_bloquear(): void
    {
        $admin = User::factory()->administrador()->create();
        $autor = User::factory()->create();
        $lector = User::factory()->create();
        [$primera, $segunda, $tercera] = Resena::factory()->for($autor, 'autor')->count(3)->create();

        foreach ([$primera, $segunda, $tercera] as $resena) {
            $this->comoUsuario($lector)->post(route('reportes.store'), [
                'tipo' => 'resena', 'id' => $resena->id, 'motivo' => 'ofensivo',
            ])->assertSessionHas('exito');
        }

        $resolver = fn (Resena $resena) => route('admin.reportes.resolver', Reporte::where('resena_id', $resena->id)->firstOrFail());
        $this->comoUsuario($admin)->get(route('admin.usuarios.index'))->assertOk()->assertSee('Sin novedad');
        $this->post($resolver($primera), ['decision' => 'bloqueado'])->assertSessionHas('error');
        $this->post($resolver($primera), [
            'decision' => 'advertido', 'advertencia' => 'Respeta a los demás usuarios.',
        ])->assertSessionHas('exito');
        $this->get(route('admin.usuarios.index'))->assertSee('Advertido')->assertSee('Respeta a los demás usuarios.');
        $this->comoUsuario($autor)->get(route('perfil'))->assertOk()->assertSee('Respeta a los demás usuarios.');

        $this->comoUsuario($admin)->post($resolver($segunda), ['decision' => 'conservado'])->assertSessionHas('exito');
        $this->assertNull($autor->fresh()->bloqueado_en);
        $this->post($resolver($tercera), ['decision' => 'bloqueado'])->assertSessionHas('exito');
        $this->get(route('admin.usuarios.index'))->assertSee('Bloqueado')->assertSee('Respeta a los demás usuarios.');
        $this->comoUsuario($autor)->get(route('chat.index'))->assertForbidden();
        $this->conBearer($autor)->getJson('/api/auth/yo')->assertForbidden();
        $this->comoUsuario($lector)->get(route('admin.usuarios.index'))->assertForbidden();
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
