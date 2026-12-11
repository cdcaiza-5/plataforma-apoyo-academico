<?php

namespace App\Services;

use App\Events\MensajePublicado;
use App\Models\Conversacion;
use App\Models\Recurso;
use App\Models\Resena;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ChatService
{
    public function __construct(private DifusionService $difusion) {}

    public function abrir(User $usuario, int $destinatario, ?string $tipo = null, ?int $publicacion = null): Conversacion
    {
        abort_if($usuario->id === $destinatario, 404);

        return Conversacion::firstOrCreate([
            'participante_a' => min($usuario->id, $destinatario),
            'participante_b' => max($usuario->id, $destinatario),
            'origen' => $tipo === null ? 'directo' : "$tipo:$publicacion",
        ], [
            'resena_id' => $tipo === 'resena' ? $publicacion : null,
            'recurso_id' => $tipo === 'recurso' ? $publicacion : null,
        ]);
    }

    public function desdePublicacion(User $usuario, string $tipo, int $id): Conversacion
    {
        return DB::transaction(function () use ($usuario, $tipo, $id) {
            $publicacion = match ($tipo) {
                'resena' => Resena::sharedLock()->findOrFail($id),
                'recurso' => Recurso::sharedLock()->findOrFail($id),
                default => abort(404),
            };

            abort_if($publicacion instanceof Resena && $publicacion->anonima, 404);

            return $this->abrir($usuario, $publicacion->user_id, $tipo, $publicacion->id);
        });
    }

    public function enviar(Conversacion $chat, User $usuario, ?string $texto, ?UploadedFile $gif): void
    {
        $ruta = null;
        $disco = Storage::disk(ArchivoService::DISCO);
        if ($gif) {
            if (strtolower($gif->getClientOriginalExtension()) !== 'gif'
                || strtolower($gif->getClientMimeType()) !== 'image/gif'
                || (new \finfo(FILEINFO_MIME_TYPE))->file($gif->getRealPath()) !== 'image/gif') {
                throw ValidationException::withMessages(['gif' => 'Selecciona un archivo GIF válido.']);
            }

            $ruta = $gif->store('chats/'.$chat->id, ArchivoService::DISCO);
            if ($ruta === false) {
                throw ValidationException::withMessages(['gif' => 'No se pudo guardar el GIF. Intenta de nuevo.']);
            }
        }

        try {
            DB::transaction(function () use ($chat, $usuario, $texto, $ruta) {
                // Serializa los envíos para mantener el orden de la conversación.
                Conversacion::lockForUpdate()->findOrFail($chat->id);
                $chat->mensajes()->create(['autor_id' => $usuario->id, 'texto' => $texto, 'gif' => $ruta]);
                $chat->touch();
            });
        } catch (Throwable $e) {
            if ($ruta !== null) {
                $disco->delete($ruta);
            }

            throw $e;
        }

        $this->difusion->difundir(new MensajePublicado($chat->id));
    }
}
