<?php

use App\Exceptions\PlataformaException;
use App\Models\Conversacion;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Support\Facades\Broadcast;

// Canal privado de una conversación: el servicio decide quién participa (y registra el intento ajeno).
Broadcast::channel('chat.{id}', function (User $usuario, string $id): bool {
    $chat = ctype_digit($id) ? Conversacion::find($id) : null;
    if ($chat === null || $usuario->bloqueado_en !== null) {
        return false;
    }

    try {
        app(ChatService::class)->exigirParticipante($chat, $usuario, 'escuchar');
    } catch (PlataformaException) {
        return false;
    }

    return true;
});
