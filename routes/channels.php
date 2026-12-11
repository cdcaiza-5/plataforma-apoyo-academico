<?php

use App\Models\Conversacion;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('chat.{id}', fn (User $usuario, string $id): bool =>
    ctype_digit($id) && (Conversacion::find($id)?->incluye($usuario) ?? false)
);
