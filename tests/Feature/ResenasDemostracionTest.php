<?php

namespace Tests\Feature;

use App\Models\Materia;
use App\Models\Resena;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ResenasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResenasDemostracionTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_seeder_completo_incluye_los_tres_tipos_y_repetir_resenas_no_duplica_datos(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->assertFalse(Materia::whereNotNull('semestre')->has('profesores', '<', 2)->exists());
        $ejemplos = Resena::whereNotNull('clave_demo');
        $cantidad = $ejemplos->count();

        $this->assertTrue((clone $ejemplos)->whereNotNull('materia_id')->whereNull('profesor_id')->exists());
        $this->assertTrue((clone $ejemplos)->whereNotNull('profesor_id')->whereNull('materia_id')->exists());
        $this->assertTrue((clone $ejemplos)->whereNotNull('materia_id')->whereNotNull('profesor_id')->exists());
        $web = Resena::where('clave_demo', 'web-campana')->firstOrFail();
        $this->assertSame('COMPA0G07', $web->materia->codigo);
        $this->assertSame('Ing. Mauricio Campaña', $web->profesor->nombre);
        $this->assertMatchesRegularExpression('/^[a-z .,:()]+$/', $web->texto);
        $this->assertTrue((clone $ejemplos)->whereLike('texto', '%🙂%')->exists());
        $this->get(route('resenas.show', $web))->assertOk()->assertDontSee('Reseña de demostración');

        $web->update(['texto' => 'Ejemplo editado desde la cuenta de prueba.']);
        $this->seed(ResenasSeeder::class);
        $this->assertSame($cantidad, $ejemplos->count());
        $this->assertSame('Ejemplo editado desde la cuenta de prueba.', $web->fresh()->texto);
    }
}
