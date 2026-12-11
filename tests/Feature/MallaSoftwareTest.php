<?php

namespace Tests\Feature;

use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Resena;
use App\Models\User;
use Database\Seeders\MallaSoftwareSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MallaSoftwareTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_panel_lateral_combina_nombre_y_semestre(): void
    {
        Materia::factory()->create(['nombre' => 'Taller Web Inicial', 'semestre' => 4]);
        Materia::factory()->create(['nombre' => 'Taller Web Superior', 'semestre' => 5]);
        Materia::factory()->create(['nombre' => 'Análisis Numérico', 'semestre' => 4]);

        foreach (['materias.index', 'materias.semestres'] as $ruta) {
            $this->get(route($ruta, ['q' => 'Web', 'semestre' => 4]))
                ->assertOk()->assertSee('Filtrar materias')->assertSee('Taller Web Inicial')
                ->assertDontSee('Taller Web Superior')->assertDontSee('Análisis Numérico');
        }
    }

    public function test_malla_publica_importa_los_ocho_semestres_y_preserva_las_fichas(): void
    {
        $existente = Materia::factory()->create(['codigo' => 'SOFT-3104', 'nombre' => 'Aplicaciones Distribuidas']);
        $this->seed(MallaSoftwareSeeder::class);
        $this->seed(MallaSoftwareSeeder::class);

        $this->assertSame('COMPA0G16', $existente->fresh()->codigo);
        $this->assertSame(48, Materia::whereNotNull('semestre')->count());
        // Datos base: docentes del directorio, sin asignaciones inventadas.
        $this->assertDatabaseCount('profesores', 104);
        $this->assertDatabaseCount('materia_profesor', 0);
        $this->assertDatabaseHas('profesores', ['nombre' => 'Freddy Mauricio Tapia León']);
        $web = Materia::where('codigo', 'COMPA0G07')->firstOrFail();
        $this->get(route('materias.show', $web))
            ->assertOk()->assertSee('Desarrollo Web Avanzado')->assertSee('Modelos de Procesos de Desarrollo de Software');
        $this->get(route('materias.semestres'))->assertOk()->assertSee('Semestre 8');
        $this->get(route('materias.index', ['q' => 'COMPA0G16']))->assertOk()->assertSee('Aplicaciones Distribuidas');
        $this->get(route('materias.malla'))->assertOk()->assertSee('malla-software-espe.pdf');
    }

    public function test_administrador_configura_requisitos_en_ambos_sentidos(): void
    {
        $admin = User::factory()->administrador()->create();
        $previa = Materia::factory()->create(['semestre' => 3]);
        $siguiente = Materia::factory()->create(['semestre' => 5]);
        $datos = [
            'nombre' => 'Seminario de prueba',
            'semestre' => 4,
            'plan_enviado' => '1',
            'prerrequisitos' => [$previa->id],
            'habilita' => [$siguiente->id],
        ];

        $this->comoUsuario($admin)->post(route('admin.materias.store'), $datos)
            ->assertRedirect(route('admin.materias.index'));
        $materia = Materia::where('nombre', $datos['nombre'])->firstOrFail();
        $this->assertTrue($previa->habilita()->whereKey($materia->id)->exists());
        $this->assertTrue($siguiente->prerrequisitos()->whereKey($materia->id)->exists());

        $this->comoUsuario($admin)->put(route('admin.materias.update', $materia), [...$datos, 'semestre' => 6])
            ->assertSessionHasErrors('habilita');
        $this->assertSame(4, $materia->fresh()->semestre);
    }

    public function test_resena_de_materia_con_docente_aparece_en_ambas_fichas(): void
    {
        $materia = Materia::factory()->create();
        $docente = Profesor::factory()->create();
        $otro = Profesor::factory()->create();
        $autor = User::factory()->create();
        $materia->profesores()->attach($docente);
        $datos = [
            'objetivo' => 'materia-'.$materia->id,
            'profesor_id' => $docente->id,
            'calificacion' => 5,
            'texto' => 'Una reseña de la materia con el docente asignado.',
        ];

        $mensaje = 'Selecciona un profesor activo asignado a esta materia';
        $this->comoUsuario($autor)->post(route('resenas.store'), [...$datos, 'profesor_id' => $otro->id])
            ->assertSessionHasErrors(['profesor_id' => $mensaje]);
        $this->conBearer($autor)->postJson('/api/resenas', [...$datos, 'profesor_id' => $otro->id])
            ->assertUnprocessable()->assertJsonPath('message', $mensaje);
        $this->assertDatabaseCount('resenas', 0);
        $this->comoUsuario($autor)->post(route('resenas.store'), $datos)->assertRedirect();
        $resena = Resena::firstOrFail();
        $this->assertSame(5.0, $docente->fresh()->promedio);
        $this->assertSame(5.0, $materia->fresh()->promedio);
        $this->comoUsuario($autor)->get(route('profesores.show', [$docente, 'materia' => $materia->id]))->assertOk()->assertSee($datos['texto']);
        $this->comoUsuario($autor)->get(route('materias.show', [$materia, 'profesor' => $docente->id]))->assertOk()->assertSee($datos['texto']);
        $this->comoUsuario($autor)->get(route('profesores.show', $otro))->assertOk()->assertDontSee($datos['texto']);
        $this->comoUsuario($autor)->delete(route('resenas.destroy', $resena))->assertRedirect();
        $this->assertNull($docente->fresh()->promedio);
        $this->assertNull($materia->fresh()->promedio);
    }

    public function test_un_estudiante_ve_la_malla_y_distingue_los_tres_tipos_de_resena(): void
    {
        $estudiante = User::factory()->create();
        $materia = Materia::factory()->create();
        $docente = Profesor::factory()->create();
        $soloMateria = Resena::factory()->for($materia, 'materia')->create(['profesor_id' => null]);
        $soloDocente = Resena::factory()->for($docente, 'profesor')->create();
        $combinada = Resena::factory()->for($materia, 'materia')->for($docente, 'profesor')->create();

        $this->comoUsuario($estudiante)->get(route('materias.malla'))->assertOk()->assertSee('PDF original');
        $this->comoUsuario($estudiante)->get(route('resenas.show', $soloMateria))->assertOk()->assertSee('Solo materia');
        $this->comoUsuario($estudiante)->get(route('resenas.show', $soloDocente))->assertOk()->assertSee('Solo profesor');
        $this->comoUsuario($estudiante)->get(route('resenas.show', $combinada))->assertOk()
            ->assertSee('Profesor en una materia')->assertSee($docente->nombre)->assertSee($materia->nombre);
    }
}
