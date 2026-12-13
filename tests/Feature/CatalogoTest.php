<?php

namespace Tests\Feature;

use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Recurso;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_busqueda_por_nombre_ignora_mayusculas_y_tildes(): void
    {
        Profesor::factory()->create(['nombre' => 'Ing. Andrea Villacís']);
        Materia::factory()->create(['nombre' => 'Álgebra Lineal']);
        Profesor::factory()->create(['nombre' => 'Dr. Mauricio Salazar']);

        $this->get('/buscar?q=VILLACIS')->assertOk()->assertSee('Ing. Andrea Villacís')->assertDontSee('Dr. Mauricio Salazar');
        $this->get('/buscar?q=algebra')->assertOk()->assertSee('Álgebra Lineal');
        $this->getJson('/api/profesores?q=villacis')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_una_busqueda_sin_resultados_muestra_un_aviso(): void
    {
        Profesor::factory()->create(['nombre' => 'Ing. Andrea Villacís']);

        $this->get('/buscar?q=zzzz')->assertOk()->assertSee('No encontramos resultados para «zzzz»', false);
    }

    public function test_los_comodines_de_like_se_buscan_literalmente(): void
    {
        Profesor::factory()->create(['nombre' => 'Ing. Andrea Villacís']);

        $this->get('/buscar?q=%25')->assertOk()->assertDontSee('Ing. Andrea Villacís');
        $this->get('/buscar?q=_')->assertOk()->assertDontSee('Ing. Andrea Villacís');
    }

    public function test_la_ficha_muestra_solo_sus_resenas_y_el_promedio_con_un_decimal(): void
    {
        $profesor = Profesor::factory()->create();
        $otro = Profesor::factory()->create();
        Resena::factory()->paraProfesor($profesor)->create(['calificacion' => 5, 'texto' => 'Reseña de esta ficha, cinco estrellas.']);
        Resena::factory()->paraProfesor($profesor)->create(['calificacion' => 4, 'texto' => 'Reseña de esta ficha, cuatro estrellas.']);
        Resena::factory()->paraProfesor($otro)->create(['texto' => 'Reseña que pertenece a otra ficha.']);
        $profesor->recalcularPromedio();

        $this->get($profesor->urlFicha())->assertOk()
            ->assertSee('Reseña de esta ficha, cinco estrellas.')
            ->assertSee('Reseña de esta ficha, cuatro estrellas.')
            ->assertDontSee('Reseña que pertenece a otra ficha.')
            ->assertSee('4.5');
    }

    public function test_el_catalogo_de_materias_muestra_cuantos_recursos_tiene_cada_una(): void
    {
        $sinRecursos = Materia::factory()->create(['nombre' => 'Materia sin material']);
        $conRecurso = Materia::factory()->create(['nombre' => 'Materia con material']);
        Recurso::factory()->for($conRecurso)->create();

        $this->get(route('materias.index'))->assertOk()
            ->assertSeeInOrder(['Materia con material', '1 recurso', 'Materia sin material', 'Sin recursos']);
    }

    public function test_sin_resenas_se_muestra_sin_calificaciones(): void
    {
        $materia = Materia::factory()->create();

        $this->get($materia->urlFicha())->assertOk()->assertSee('Sin calificaciones');
        $this->getJson("/api/materias/{$materia->id}")->assertOk()->assertJsonPath('data.promedio', null);
    }

    public function test_la_api_publica_no_expone_correos_de_los_usuarios(): void
    {
        $autor = User::factory()->create(['email' => 'privado@apoyo.test']);
        $profesor = Profesor::factory()->create();
        Resena::factory()->paraProfesor($profesor)->create(['user_id' => $autor->id]);

        $this->getJson("/api/profesores/{$profesor->id}/resenas")->assertOk()->assertDontSee('privado@apoyo.test');
        $this->get($profesor->urlFicha())->assertDontSee('privado@apoyo.test');

        // Solo el propietario ve su correo.
        $this->conBearer($autor)->getJson('/api/auth/yo')->assertJsonPath('data.email', 'privado@apoyo.test');
        $this->conBearer(User::factory()->create())->getJson('/api/auth/yo')->assertJsonMissing(['email' => 'privado@apoyo.test']);
    }

    public function test_los_contadores_de_los_formularios_de_administracion_tienen_donde_escribir(): void
    {
        $admin = User::factory()->administrador()->create();
        $paginas = [
            route('admin.profesores.create'), route('admin.profesores.edit', Profesor::factory()->create()),
            route('admin.materias.create'), route('admin.materias.edit', Materia::factory()->create()),
        ];

        foreach ($paginas as $pagina) {
            // Sin el elemento de salida, contadores() fallaba y detenía el resto del JavaScript de la página.
            $this->comoUsuario($admin)->get($pagina)->assertOk()
                ->assertSee('data-contador="contador-descripcion"', false)
                ->assertSee('id="contador-descripcion"', false);
        }
    }

    public function test_la_pagina_de_estado_no_revela_detalles_de_la_base(): void
    {
        $this->get('/estado')->assertOk()
            ->assertSee('Base de datos (db): Funcionando: PostgreSQL')
            ->assertDontSee(DB::scalar('select version()'));

        // Con la base caída, la página lo dice sin mostrar el mensaje del error.
        config([
            'database.connections.caida' => ['host' => 'nodo-inexistente.invalid'] + config('database.connections.pgsql'),
            'database.default' => 'caida',
        ]);
        $this->get('/estado')->assertOk()
            ->assertSee('Base de datos (db): Caído')
            ->assertDontSee('nodo-inexistente')
            ->assertDontSee('SQLSTATE');

        // RefreshDatabase revierte su transacción en la conexión por defecto.
        config(['database.default' => 'pgsql']);
    }
}
