<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Materia;
use App\Models\User;
use Database\Seeders\DemostracionSeeder;
use Database\Seeders\DocentesDemostracionSeeder;
use Database\Seeders\ModeracionSeeder;
use Database\Seeders\RecursosSeeder;
use Database\Seeders\ResenasSeeder;
use Database\Seeders\UsuariosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * Demostración frente a producción: en producción solo hay datos reales (malla y
 * docentes del directorio), ninguna cuenta con contraseña conocida.
 */
class ModosDeDatosTest extends TestCase
{
    use RefreshDatabase;

    public function test_en_produccion_solo_se_cargan_los_datos_base(): void
    {
        Storage::fake('local');
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful()->run();

        $this->assertDatabaseCount('materias', 48);
        $this->assertTrue(Materia::where('codigo', 'COMPA0G09')->firstOrFail()->prerrequisitos()->exists());
        $this->assertDatabaseCount('profesores', 104);
        $this->assertDatabaseHas('profesores', ['nombre' => 'Ing. Mauricio Campaña']);
        $this->assertDatabaseMissing('profesores', ['nombre' => 'Ing. Andrea Villacís']);
        foreach (['users', 'resenas', 'recursos', 'comentarios', 'reportes', 'materia_profesor'] as $tabla) {
            $this->assertDatabaseCount($tabla, 0);
        }
    }

    public function test_ningun_seeder_de_demostracion_corre_en_produccion(): void
    {
        $this->app['env'] = 'production';

        foreach ([DemostracionSeeder::class, UsuariosSeeder::class, DocentesDemostracionSeeder::class,
            RecursosSeeder::class, ResenasSeeder::class, ModeracionSeeder::class] as $seeder) {
            $error = null;
            try {
                $this->app->make($seeder)->setContainer($this->app)->__invoke();
            } catch (RuntimeException $e) {
                $error = $e;
            }

            $this->assertNotNull($error, "$seeder corrió en producción");
            $this->assertStringContainsString('APP_ENV=production', $error->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_el_seeder_agrega_las_cuentas_nuevas_sin_sobrescribir_cuentas_existentes(): void
    {
        $cuenta = User::factory()->create(['email' => 'mateo.r@apoyo.test', 'name' => 'mateo.actualizado']);
        $this->seed(UsuariosSeeder::class);
        $this->seed(UsuariosSeeder::class);

        $this->assertDatabaseCount('users', 22);
        $this->assertSame('mateo.actualizado', $cuenta->fresh()->name);
        $this->assertTrue(User::where('email', 'admin@apoyo.test')->firstOrFail()->esAdministrador());
        $nueva = User::where('email', 'lucia.m@apoyo.test')->firstOrFail();
        $this->assertTrue(Hash::check('password', $nueva->password));
    }

    public function test_admin_crear_crea_una_cuenta_de_administracion_que_puede_entrar(): void
    {
        $crear = fn (string $clave) => $this->artisan('admin:crear')
            ->expectsQuestion('Nombre de usuario', 'direccion.carrera')
            ->expectsQuestion('Correo', 'Direccion@Espe.test')
            ->expectsQuestion('Contraseña (mínimo 8 caracteres, con letras y números)', $clave)
            ->expectsQuestion('Repite la contraseña', $clave);

        $crear('corta')->assertFailed()->run();
        $this->assertDatabaseCount('users', 0);

        $crear('segura123')->assertSuccessful()->run();
        $admin = User::sole();
        $this->assertSame(Rol::Administrador, $admin->rol);
        $this->assertSame('direccion@espe.test', $admin->email);
        $this->assertTrue(Hash::check('segura123', $admin->password));

        $this->artisan('admin:crear', ['--si-falta' => true])
            ->expectsOutput('Ya existe un administrador; no se crea otro.')->assertSuccessful()->run();
        $this->assertDatabaseCount('users', 1);

        $this->postJson('/api/auth/login', ['email' => 'direccion@espe.test', 'password' => 'segura123'])
            ->assertOk()->assertJsonPath('usuario.rol', Rol::Administrador->value);
    }
}
