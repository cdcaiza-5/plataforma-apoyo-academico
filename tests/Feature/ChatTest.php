<?php

namespace Tests\Feature;

use App\Models\Resena;
use App\Models\Recurso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_busqueda_y_publicacion_abren_conversaciones_privadas(): void
    {
        Storage::fake('local');
        $autor = User::factory()->create(['name' => 'Gabriela Prueba']);
        $lector = User::factory()->create();
        $resena = Resena::factory()->for($autor, 'autor')->create(['anonima' => false]);
        $ruta = route('chat.publicacion', ['resena', $resena->id]);

        $this->comoUsuario($lector)->get(route('chat.index', ['q' => 'Gabriela']))
            ->assertOk()->assertSee('Gabriela Prueba')->assertDontSee($autor->email);

        $directo = $this->comoUsuario($lector)->post(route('chat.directo', $autor))->headers->get('Location');
        $chat = $this->comoUsuario($lector)->post($ruta)->headers->get('Location');
        $this->assertNotSame($directo, $chat);
        $this->comoUsuario($lector)->post($ruta)->assertRedirect($chat);
        $this->comoUsuario($lector)->get($chat)->assertOk()->assertSee($resena->texto);
        $this->comoUsuario($lector)->get(route('resenas.show', $resena))->assertOk()->assertSee($resena->texto);
        $this->comoUsuario(User::factory()->create())->get($chat)->assertNotFound();
        $this->post($chat, ['texto' => 'Intento ajeno'])->assertNotFound();
        $this->comoUsuario($lector)->postJson($chat, ['gif' => $this->pdfValido('falso.gif')])
            ->assertJsonValidationErrors('gif');

        $gif = UploadedFile::fake()->createWithContent('saludo.gif', base64_decode(
            'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'
        ));
        $this->comoUsuario($lector)->post($chat, ['texto' => 'Hola', 'gif' => $gif])->assertRedirect($chat);
        $mensaje = \App\Models\Mensaje::firstOrFail();
        $urlGif = route('chat.gif', [$mensaje->conversacion_id, $mensaje]);
        $this->comoUsuario($autor)->get($urlGif)->assertOk()->assertHeader('Content-Type', 'image/gif');
        $this->comoUsuario(User::factory()->create())->get($urlGif)->assertNotFound();
    }

    public function test_no_se_puede_iniciar_chat_desde_una_resena_anonima(): void
    {
        $resena = Resena::factory()->create(['anonima' => true]);
        $this->comoUsuario(User::factory()->create())
            ->post(route('chat.publicacion', ['resena', $resena->id]))->assertNotFound();
    }

    public function test_el_chat_conserva_su_historial_si_se_elimina_el_recurso(): void
    {
        $lector = User::factory()->create();
        $recurso = Recurso::factory()->create();
        $chat = $this->comoUsuario($lector)->post(route('chat.publicacion', ['recurso', $recurso->id]))
            ->headers->get('Location');

        $this->comoUsuario($lector)->post($chat, ['texto' => 'Gracias por el material'])->assertRedirect($chat);
        $this->get($chat)->assertSee(route('recursos.show', $recurso));
        $recurso->delete();
        $this->get($chat)->assertOk()->assertSee('Gracias por el material')
            ->assertSee('La publicación ya no está disponible.');
    }
}
