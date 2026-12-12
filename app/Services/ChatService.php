<?php

namespace App\Services;

use App\Events\MensajePublicado;
use App\Exceptions\AccionNoPermitidaException;
use App\Exceptions\ArchivoInvalidoException;
use App\Exceptions\ContenidoNoDisponibleException;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Recurso;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Mensajería privada entre dos personas. Los logs guardan solo identificadores:
 * nunca el texto de un mensaje ni el nombre de un adjunto.
 */
class ChatService
{
    public function __construct(private DifusionService $difusion, private ArchivoService $archivos) {}

    public function abrir(User $usuario, int $destinatario): Conversacion
    {
        $chat = $this->conversacion($usuario, $destinatario);
        $this->registrarInicio($chat, $usuario);

        return $chat;
    }

    public function desdePublicacion(User $usuario, string $tipo, int $id): Conversacion
    {
        $chat = DB::transaction(function () use ($usuario, $tipo, $id) {
            $publicacion = match ($tipo) {
                'resena' => Resena::sharedLock()->find($id),
                'recurso' => Recurso::sharedLock()->find($id),
                default => null,
            };

            // Una reseña anónima responde igual que una inexistente: su autor no se puede contactar.
            if ($publicacion === null || ($publicacion instanceof Resena && $publicacion->anonima)) {
                Log::channel('mensajeria')->warning('Conversación rechazada: publicación no disponible', [
                    'usuario' => $usuario->id,
                    'origen' => "$tipo:$id",
                ]);

                throw new ContenidoNoDisponibleException('La publicación');
            }

            return $this->conversacion($usuario, $publicacion->user_id, $tipo, $publicacion->id);
        });

        $this->registrarInicio($chat, $usuario);

        return $chat;
    }

    /**
     * Solo los dos participantes leen, escriben o escuchan una conversación.
     */
    public function exigirParticipante(Conversacion $chat, User $usuario, string $accion): void
    {
        if (! $chat->incluye($usuario)) {
            Log::channel('mensajeria')->warning('Acceso a conversación ajena rechazado', [
                'conversacion' => $chat->id,
                'usuario' => $usuario->id,
                'accion' => $accion,
            ]);

            throw new ContenidoNoDisponibleException('La conversación');
        }
    }

    public function enviar(Conversacion $chat, User $usuario, ?string $texto, ?UploadedFile $gif, array $archivos = []): Mensaje
    {
        $this->exigirParticipante($chat, $usuario, 'escribir');

        $ruta = null;
        $disco = Storage::disk(ArchivoService::DISCO);
        if ($gif) {
            if (strtolower($gif->getClientOriginalExtension()) !== 'gif'
                || strtolower($gif->getClientMimeType()) !== 'image/gif'
                || (new \finfo(FILEINFO_MIME_TYPE))->file($gif->getRealPath()) !== 'image/gif') {
                $this->rechazarGif($chat, $usuario, 'no es un GIF válido');

                throw new ArchivoInvalidoException($gif->getClientOriginalName(), 'no es un GIF válido');
            }

            $ruta = $gif->store('chats/'.$chat->id, ArchivoService::DISCO);
            if ($ruta === false) {
                $this->rechazarGif($chat, $usuario, 'no se pudo guardar');

                throw new ArchivoInvalidoException($gif->getClientOriginalName(), 'no se pudo guardar, intenta de nuevo');
            }
        }

        $guardados = [];

        try {
            $guardados = $this->archivos->guardarTodos($archivos, chatId: $chat->id);
            $mensaje = DB::transaction(function () use ($chat, $usuario, $texto, $ruta, $guardados) {
                $this->exigirComunicacion($usuario->id, $chat->interlocutor($usuario)->id);
                // Serializa los envíos para mantener el orden de la conversación.
                Conversacion::lockForUpdate()->findOrFail($chat->id);
                $mensaje = $chat->mensajes()->create(['autor_id' => $usuario->id, 'texto' => $texto, 'gif' => $ruta]);
                $mensaje->adjuntos()->createMany($guardados);
                $chat->touch();

                return $mensaje;
            });
        } catch (Throwable $e) {
            $this->archivos->eliminar(array_column($guardados, 'ruta'));
            if ($ruta !== null) {
                $disco->delete($ruta);
            }

            throw $e;
        }

        Log::channel('mensajeria')->info('Mensaje enviado', [
            'conversacion' => $chat->id,
            'mensaje' => $mensaje->id,
            'autor' => $usuario->id,
            'con_gif' => $ruta !== null,
            'adjuntos' => count($guardados),
        ]);

        $this->difusion->difundir(new MensajePublicado($chat->id));

        return $mensaje;
    }

    public function bloqueoPersonal(User $usuario, User $otraPersona): bool
    {
        return DB::table('bloqueos_chat')->where([
            'bloqueante_id' => $usuario->id,
            'bloqueado_id' => $otraPersona->id,
        ])->exists();
    }

    public function cambiarBloqueo(User $usuario, User $otraPersona, bool $bloquear): void
    {
        $cambios = DB::transaction(function () use ($usuario, $otraPersona, $bloquear) {
            $this->bloquearParticipantes($usuario->id, $otraPersona->id);
            $par = ['bloqueante_id' => $usuario->id, 'bloqueado_id' => $otraPersona->id];

            return $bloquear
                ? DB::table('bloqueos_chat')->insertOrIgnore($par)
                : DB::table('bloqueos_chat')->where($par)->delete();
        });

        // Repetir la misma acción no cambia nada y no se registra.
        if ($cambios > 0) {
            Log::channel('mensajeria')->info($bloquear ? 'Contacto bloqueado' : 'Contacto desbloqueado', [
                'usuario' => $usuario->id,
                'contacto' => $otraPersona->id,
            ]);
        }
    }

    public function comunicacionDisponible(User $usuario, User $otraPersona): bool
    {
        return ! $usuario->estaBloqueado()
            && ! $otraPersona->estaBloqueado()
            && ! $this->bloqueoPersonal($usuario, $otraPersona)
            && ! $this->bloqueoPersonal($otraPersona, $usuario);
    }

    private function bloquearParticipantes(int $primero, int $segundo)
    {
        return User::whereKey([$primero, $segundo])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }

    private function exigirComunicacion(int $usuario, int $destinatario): void
    {
        $personas = $this->bloquearParticipantes($usuario, $destinatario);

        if (! isset($personas[$usuario], $personas[$destinatario])
            || ! $this->comunicacionDisponible($personas[$usuario], $personas[$destinatario])) {
            throw new AccionNoPermitidaException('La comunicación con esta cuenta está bloqueada');
        }
    }

    private function conversacion(User $usuario, int $destinatario, ?string $tipo = null, ?int $publicacion = null): Conversacion
    {
        $origen = $tipo === null ? 'directo' : "$tipo:$publicacion";

        if ($usuario->id === $destinatario) {
            Log::channel('mensajeria')->warning('Conversación rechazada: consigo mismo', [
                'usuario' => $usuario->id,
                'origen' => $origen,
            ]);

            throw new AccionNoPermitidaException('No puedes iniciar una conversación contigo mismo');
        }

        return DB::transaction(function () use ($usuario, $destinatario, $origen, $tipo, $publicacion) {
            $this->exigirComunicacion($usuario->id, $destinatario);

            return Conversacion::firstOrCreate([
                'participante_a' => min($usuario->id, $destinatario),
                'participante_b' => max($usuario->id, $destinatario),
                'origen' => $origen,
            ], [
                'resena_id' => $tipo === 'resena' ? $publicacion : null,
                'recurso_id' => $tipo === 'recurso' ? $publicacion : null,
            ]);
        });
    }

    private function registrarInicio(Conversacion $chat, User $usuario): void
    {
        if ($chat->wasRecentlyCreated) {
            Log::channel('mensajeria')->info('Conversación iniciada', [
                'conversacion' => $chat->id,
                'usuario' => $usuario->id,
                'origen' => $chat->origen,
            ]);
        }
    }

    private function rechazarGif(Conversacion $chat, User $usuario, string $motivo): void
    {
        Log::channel('mensajeria')->warning('GIF rechazado', [
            'conversacion' => $chat->id,
            'usuario' => $usuario->id,
            'motivo' => $motivo,
        ]);
    }
}
