<?php

namespace Tests\Feature;

use App\Models\Mensaje;
use App\Models\Profesor;
use App\Models\Reporte;
use App\Models\Resena;
use App\Models\Recurso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
        $this->comoUsuario($lector)->get($chat)->assertOk()->assertSee(Str::limit($resena->texto, 200));
        $this->comoUsuario($lector)->get(route('resenas.show', $resena))->assertOk()->assertSee($resena->texto);
        $this->comoUsuario(User::factory()->create())->get($chat)->assertNotFound();
        $this->post($chat, ['texto' => 'Intento ajeno'])->assertNotFound();
        $this->comoUsuario($lector)->post($chat, ['texto' => 'Mira esto', 'gif' => $this->pdfValido('falso.gif')])
            ->assertSessionHasErrors(['gif' => 'El archivo «falso.gif» fue rechazado: no es un GIF válido'])
            ->assertSessionHasInput('texto', 'Mira esto');
        $this->assertDatabaseCount('mensajes', 0);

        $gif = UploadedFile::fake()->createWithContent('saludo.gif', base64_decode(
            'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'
        ));
        $this->comoUsuario($lector)->post($chat, ['texto' => 'Hola', 'gif' => $gif])->assertRedirect($chat);
        $mensaje = \App\Models\Mensaje::firstOrFail();
        $urlGif = route('chat.gif', [$mensaje->conversacion_id, $mensaje]);
        $this->comoUsuario($autor)->get($urlGif)->assertOk()->assertHeader('Content-Type', 'image/gif');
        $this->comoUsuario(User::factory()->create())->get($urlGif)->assertNotFound();
    }

    public function test_envia_fotos_y_pdf_sin_texto_y_protege_sus_adjuntos(): void
    {
        $disco = Storage::fake('local');
        $autor = User::factory()->create();
        $receptor = User::factory()->create();
        $intruso = User::factory()->create();
        $admin = User::factory()->administrador()->create();
        $chat = $this->comoUsuario($autor)->post(route('chat.directo', $receptor))->headers->get('Location');
        $otroChat = $this->post(route('chat.directo', $intruso))->headers->get('Location');

        $this->post($chat, [])->assertSessionHasErrors('texto');
        $this->post($chat, ['archivos' => [$this->pdfValido('falsa.png')]])->assertSessionHasErrors('archivos');
        $this->assertDatabaseCount('mensajes', 0);
        $this->post($chat, ['archivos' => [$this->pngValido(), $this->pdfValido()]])->assertRedirect($chat);
        $mensaje = Mensaje::sole();
        $foto = $mensaje->adjuntos()->where('mime', 'image/png')->sole();
        $pdf = $mensaje->adjuntos()->where('mime', 'application/pdf')->sole();
        $disco->assertExists([$foto->ruta, $pdf->ruta]);

        $urlFoto = route('chat.adjunto', [$mensaje->conversacion_id, $foto]);
        $urlPdf = route('chat.adjunto', [$mensaje->conversacion_id, $pdf]);
        $this->get(route('chat.adjunto', [basename($otroChat), $foto]))->assertNotFound();
        $this->comoUsuario($intruso)->get($urlPdf)->assertNotFound();
        $this->comoUsuario($receptor)->get($chat)->assertOk()->assertSee($urlFoto)->assertSee($urlPdf);
        $this->get($urlFoto)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get($urlPdf)->assertDownload('apuntes.pdf');

        $this->post(route('reportes.store'), ['tipo' => 'mensaje', 'id' => $mensaje->id, 'motivo' => 'otro'])
            ->assertSessionHas('exito');
        $reporte = Reporte::sole();
        $urlAdmin = route('admin.reportes.adjunto', [$reporte, $pdf]);
        $this->get($urlAdmin)->assertForbidden();
        $this->comoUsuario($admin)->get(route('admin.reportes.show', $reporte))->assertOk()->assertSee($urlAdmin);
        $this->get($urlAdmin)->assertDownload('apuntes.pdf');
        $this->get($urlPdf)->assertNotFound();
    }

    public function test_solo_el_receptor_puede_reportar_un_mensaje_y_admin_revisa_el_reporte(): void
    {
        $autor = User::factory()->create();
        $lector = User::factory()->create();
        $admin = User::factory()->administrador()->create();
        $chat = $this->comoUsuario($autor)->post(route('chat.directo', $lector))->headers->get('Location');
        $this->post($chat, ['texto' => 'Mensaje privado para revisión'])->assertRedirect($chat);
        $mensaje = Mensaje::firstOrFail();
        $datos = ['tipo' => 'mensaje', 'id' => $mensaje->id, 'motivo' => 'ofensivo'];

        $this->post(route('reportes.store'), $datos)->assertSessionHas('error');
        $this->comoUsuario(User::factory()->create())->post(route('reportes.store'), $datos)->assertSessionHas('error');
        $this->assertDatabaseCount('reportes', 0);

        $this->comoUsuario($lector)->get($chat)->assertSee('Reportar mensaje', false);
        $this->post(route('reportes.store'), $datos)->assertSessionHas('exito');
        $this->post(route('reportes.store'), $datos)->assertSessionHas('error');
        $reporte = Reporte::firstOrFail();

        $this->get(route('admin.reportes.show', $reporte))->assertForbidden();
        $this->comoUsuario($admin)->get($chat)->assertNotFound();
        $this->get(route('admin.reportes.show', $reporte))->assertOk()->assertSee('Mensaje privado para revisión');
        $this->get(route('admin.reportes.index'))->assertOk();
        $this->conBearer($admin)->getJson('/api/admin/reportes')->assertOk()
            ->assertJsonPath('data.0.contenido.tipo', 'mensaje');
    }

    public function test_quien_reporta_un_mensaje_puede_ocultarlo_solo_en_su_chat(): void
    {
        $autor = User::factory()->create();
        $lector = User::factory()->create();
        $admin = User::factory()->administrador()->create();
        $chat = $this->comoUsuario($autor)->post(route('chat.directo', $lector))->headers->get('Location');
        $this->post($chat, ['texto' => 'Mensaje ofensivo para ocultar'])->assertRedirect($chat);
        $this->post($chat, ['texto' => 'Mensaje reportado sin ocultar'])->assertRedirect($chat);
        [$ofensivo, $visible] = Mensaje::orderBy('id')->get()->all();

        $this->comoUsuario($lector)->get($chat)->assertSee('Ocultar este mensaje en mi chat');
        $this->post(route('reportes.store'), ['tipo' => 'mensaje', 'id' => $ofensivo->id, 'motivo' => 'ofensivo', 'ocultar' => '1'])
            ->assertSessionHas('exito', fn ($m) => str_contains($m, 'ya no se muestra en tu chat'));
        $this->post(route('reportes.store'), ['tipo' => 'mensaje', 'id' => $visible->id, 'motivo' => 'spam'])
            ->assertSessionHas('exito', fn ($m) => ! str_contains($m, 'ya no se muestra'));
        $this->assertDatabaseCount('bloqueos_chat', 0);

        // Queda tras «Ver», sin borrarse, y ya no se ofrece reportarlo otra vez.
        $this->get($chat)->assertOk()
            ->assertSeeInOrder(['Ocultaste este mensaje al reportarlo', 'Mensaje ofensivo para ocultar', 'Mensaje reportado sin ocultar', 'Reportaste este mensaje.'])
            ->assertDontSee('Reportar mensaje', false);
        $this->assertSame(1, substr_count($this->get($chat)->getContent(), 'Ocultaste este mensaje'));

        // El autor y administración lo siguen viendo.
        $this->comoUsuario($autor)->get($chat)->assertSee('Mensaje ofensivo para ocultar')->assertDontSee('Ocultaste este mensaje');
        $this->comoUsuario($admin)->get(route('admin.reportes.show', Reporte::where('mensaje_id', $ofensivo->id)->sole()))
            ->assertOk()->assertSee('Mensaje ofensivo para ocultar')->assertSee('Quien lo reportó lo ocultó en su chat.');

        // Ocultar solo aplica a mensajes.
        $resena = Resena::factory()->create();
        $this->comoUsuario($lector)->post(route('reportes.store'), ['tipo' => 'resena', 'id' => $resena->id, 'motivo' => 'spam', 'ocultar' => '1'])
            ->assertSessionHas('exito');
        $this->assertFalse(Reporte::where('resena_id', $resena->id)->sole()->oculta_mensaje);
    }

    public function test_al_reportar_un_mensaje_se_puede_bloquear_al_contacto(): void
    {
        $autor = User::factory()->create();
        $lector = User::factory()->create();
        $chat = $this->comoUsuario($autor)->post(route('chat.directo', $lector))->headers->get('Location');
        $this->post($chat, ['texto' => 'Mensaje que motiva el bloqueo'])->assertRedirect($chat);
        $log = $this->capturarLog('mensajeria');

        $this->comoUsuario($lector)->get($chat)->assertSee('Bloquear a este contacto');
        $this->post(route('reportes.store'), ['tipo' => 'mensaje', 'id' => Mensaje::sole()->id, 'motivo' => 'ofensivo', 'bloquear' => '1'])
            ->assertSessionHas('exito', fn ($m) => str_contains($m, 'bloqueaste a este contacto') && ! str_contains($m, 'ya no se muestra'));

        $this->assertDatabaseHas('bloqueos_chat', ['bloqueante_id' => $lector->id, 'bloqueado_id' => $autor->id]);
        $this->assertTrue($log->hasInfoThatContains('Contacto bloqueado'));
        $this->get($chat)->assertSee('Bloqueaste a este contacto.')->assertSee('Mensaje que motiva el bloqueo');
        $this->comoUsuario($autor)->post($chat, ['texto' => 'Otro intento'])->assertSessionHas('error');
        $this->assertSame(1, Mensaje::count());
    }

    public function test_el_bloqueo_personal_detiene_envios_en_ambos_sentidos_y_es_reversible(): void
    {
        $primero = User::factory()->create();
        $segundo = User::factory()->create();
        $chat = $this->comoUsuario($primero)->post(route('chat.directo', $segundo))->headers->get('Location');
        $id = basename($chat);
        $log = $this->capturarLog('mensajeria');

        $this->put(route('chat.bloqueo', $id))->assertRedirect($chat);
        $this->put(route('chat.bloqueo', $id))->assertRedirect($chat);
        $bloqueos = collect($log->getRecords())->where('message', 'Contacto bloqueado');
        $this->assertCount(1, $bloqueos, 'Repetir el bloqueo no se registra de nuevo');
        $this->assertSame(['usuario' => $primero->id, 'contacto' => $segundo->id], $bloqueos->first()->context);
        $this->get($chat)->assertSee('Bloqueaste a este contacto.');
        $this->post($chat, ['texto' => 'Intento del bloqueante'])->assertSessionHas('error');
        $this->comoUsuario($segundo)->post($chat, ['texto' => 'Intento del bloqueado'])->assertSessionHas('error');
        $this->post(route('chat.directo', $primero))->assertSessionHas('error');
        $this->delete(route('chat.bloqueo', $id))->assertRedirect($chat);
        $this->post($chat, ['texto' => 'El otro usuario sigue bloqueándome'])->assertSessionHas('error');
        $this->assertDatabaseCount('mensajes', 0);

        $this->comoUsuario($primero)->delete(route('chat.bloqueo', $id))->assertRedirect($chat);
        $this->assertTrue($log->hasInfoThatContains('Contacto desbloqueado'));
        $this->comoUsuario($segundo)->post($chat, ['texto' => 'Contacto restablecido'])->assertRedirect($chat);
        $this->assertDatabaseCount('mensajes', 1);
    }

    public function test_no_se_puede_iniciar_chat_desde_una_resena_anonima(): void
    {
        $resena = Resena::factory()->create(['anonima' => true]);
        $lector = User::factory()->create();

        // Responde igual que si la reseña no existiera: no confirma nada sobre su autor.
        foreach ([$resena->id, $resena->id + 1000] as $id) {
            $this->comoUsuario($lector)->post(route('chat.publicacion', ['resena', $id]))
                ->assertRedirect()->assertSessionHas('error', 'La publicación ya no está disponible');
        }
        $this->assertDatabaseCount('conversaciones', 0);
    }

    public function test_la_mensajeria_registra_eventos_sin_guardar_el_contenido(): void
    {
        $log = $this->capturarLog('mensajeria');
        $autor = User::factory()->create();
        $lector = User::factory()->create();
        $intruso = User::factory()->create();

        $chat = $this->comoUsuario($lector)->post(route('chat.directo', $autor))->headers->get('Location');
        $this->comoUsuario($lector)->post(route('chat.directo', $autor))->assertRedirect($chat);
        $this->comoUsuario($lector)->post($chat, ['texto' => 'Texto privado que no va al log'])->assertRedirect($chat);
        $this->comoUsuario($lector)->post($chat, ['gif' => $this->pdfValido('nombre-privado.gif')]);
        $this->comoUsuario($intruso)->get($chat)->assertNotFound();
        $this->comoUsuario($intruso)->post($chat, ['texto' => 'Intento ajeno'])->assertNotFound();

        $registros = collect($log->getRecords());
        $this->assertSame(1, $registros->where('message', 'Conversación iniciada')->count());
        $this->assertTrue($log->hasInfoThatContains('Mensaje enviado'));
        $this->assertTrue($log->hasWarningThatContains('GIF rechazado'));
        $this->assertSame(['leer', 'escribir'], $registros->where('message', 'Acceso a conversación ajena rechazado')
            ->map(fn ($r) => $r->context['accion'])->values()->all());

        $texto = $this->textoDelLog($log);
        $this->assertStringNotContainsString('Texto privado', $texto);
        $this->assertStringNotContainsString('nombre-privado', $texto);
        $this->assertStringNotContainsString('Intento ajeno', $texto);
    }

    public function test_no_se_puede_conversar_consigo_mismo(): void
    {
        $usuario = User::factory()->create();
        $this->comoUsuario($usuario)->post(route('chat.directo', $usuario))
            ->assertRedirect()->assertSessionHas('error', 'No puedes iniciar una conversación contigo mismo');
        $this->assertDatabaseCount('conversaciones', 0);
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

    public function test_el_navegador_busca_a_reverb_en_el_puerto_configurado(): void
    {
        config(['services.reverb.puerto_publico' => 8081]);
        $lector = User::factory()->create();
        $chat = $this->comoUsuario($lector)->post(route('chat.directo', User::factory()->create()))->headers->get('Location');

        $this->get(route('profesores.show', Profesor::factory()->create()))->assertOk()->assertSee('wsPort: 8081', false);
        $this->comoUsuario($lector)->get($chat)->assertOk()->assertSee('wsPort: 8081', false);
    }
}
