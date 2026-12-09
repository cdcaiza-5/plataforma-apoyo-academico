<?php

namespace Tests\Feature;

use App\Exceptions\ArchivoInvalidoException;
use App\Models\Archivo;
use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Resena;
use App\Models\User;
use App\Services\ArchivoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchivosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(ArchivoService::DISCO);
    }

    public function test_un_recurso_con_pdf_y_png_validos_se_guarda_en_el_disco_privado(): void
    {
        $materia = Materia::factory()->create();

        $this->comoUsuario(User::factory()->create())->post('/recursos', [
            'materia_id' => $materia->id,
            'titulo' => 'Resumen del primer parcial',
            'archivos' => [$this->pdfValido(), $this->pngValido()],
        ])->assertSessionHas('exito');

        $archivos = Archivo::all();
        $this->assertCount(2, $archivos);
        $this->assertEqualsCanonicalizing(['application/pdf', 'image/png'], $archivos->pluck('mime')->all());
        foreach ($archivos as $archivo) {
            Storage::disk(ArchivoService::DISCO)->assertExists($archivo->ruta);
            $this->assertStringNotContainsString($archivo->nombre_original, $archivo->ruta, 'El nombre en disco no debe ser el original.');
        }
    }

    public function test_rechaza_extensiones_no_permitidas(): void
    {
        $this->comoUsuario(User::factory()->create())->post('/recursos', [
            'materia_id' => Materia::factory()->create()->id,
            'titulo' => 'Programa',
            'archivos' => [UploadedFile::fake()->createWithContent('virus.exe', 'MZ'.str_repeat("\0", 64))],
        ])->assertSessionHasErrors('archivos.0');

        $this->assertDatabaseCount('recursos', 0);
        $this->assertEmpty(Storage::disk(ArchivoService::DISCO)->allFiles());
    }

    public function test_rechaza_archivos_de_mas_de_10_mb(): void
    {
        $this->conBearer(User::factory()->create())->postJson('/api/resenas', [
            'tipo' => 'profesor',
            'objetivo_id' => Profesor::factory()->create()->id,
            'texto' => 'Adjunto el sílabo completo escaneado.',
            'calificacion' => 4,
            'archivos' => [UploadedFile::fake()->create('silabo.pdf', 10241, 'application/pdf')],
        ])->assertJsonValidationErrors('archivos.0');

        $this->assertDatabaseCount('resenas', 0);
    }

    public function test_detecta_contenido_falsificado_aunque_la_extension_sea_valida(): void
    {
        $falso = UploadedFile::fake()->createWithContent('apuntes.pdf', '<?php echo "no soy un PDF"; ?>');

        try {
            app(ArchivoService::class)->validar($falso);
            $this->fail('Se esperaba ArchivoInvalidoException.');
        } catch (ArchivoInvalidoException $e) {
            $this->assertStringContainsString('apuntes.pdf', $e->getMessage());
        }

        // Por HTTP lo rechaza la regla "mimes" del Form Request o, si la pasara,
        // el servicio (segunda barrera). En ambos casos no se guarda nada.
        $this->comoUsuario(User::factory()->create())->post('/recursos', [
            'materia_id' => Materia::factory()->create()->id,
            'titulo' => 'Apuntes',
            'archivos' => [$falso],
        ])->assertRedirect();

        $this->assertDatabaseCount('recursos', 0);
        $this->assertEmpty(Storage::disk(ArchivoService::DISCO)->allFiles());
    }

    public function test_si_la_transaccion_falla_se_borran_los_archivos_ya_guardados(): void
    {
        // Materia inactiva: los archivos se guardan antes de la transacción,
        // la transacción se revierte y la compensación los elimina.
        $materia = Materia::factory()->inactiva()->create();

        $this->comoUsuario(User::factory()->create())->post('/recursos', [
            'materia_id' => $materia->id,
            'titulo' => 'No debería publicarse',
            'archivos' => [$this->pdfValido()],
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('recursos', 0);
        $this->assertDatabaseCount('archivos', 0);
        $this->assertEmpty(Storage::disk(ArchivoService::DISCO)->allFiles());
    }

    public function test_los_adjuntos_de_una_resena_eliminada_ya_no_se_sirven(): void
    {
        $autor = User::factory()->create();
        $profesor = Profesor::factory()->create();

        $this->conBearer($autor)->postJson('/api/resenas', [
            'tipo' => 'profesor', 'objetivo_id' => $profesor->id,
            'texto' => 'Comparto el horario de tutorías.', 'calificacion' => 5,
            'archivos' => [$this->pngValido('horario.png')],
        ])->assertCreated();

        $archivo = Archivo::firstOrFail();
        $this->get(route('archivos.ver', $archivo))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->conBearer($autor)->deleteJson('/api/resenas/'.Resena::firstOrFail()->id)->assertNoContent();
        $this->get(route('archivos.ver', $archivo))->assertNotFound();
    }
}
