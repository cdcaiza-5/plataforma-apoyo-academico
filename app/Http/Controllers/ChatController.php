<?php

namespace App\Http\Controllers;

use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\User;
use App\Services\ArchivoService;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();
        $q = trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
        $personas = $q === '' ? collect() : User::query()
            ->whereKeyNot($usuario->id)
            ->whereLike('name', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%')
            ->orderBy('name')->orderBy('id')->limit(20)->get(['id', 'name']);

        $chats = Conversacion::with(['primero:id,name', 'segundo:id,name'])
            ->where('participante_a', $usuario->id)->orWhere('participante_b', $usuario->id)
            ->latest('updated_at')->orderByDesc('id')->simplePaginate(20)->withQueryString();

        return view('chat.index', compact('usuario', 'q', 'personas', 'chats'));
    }

    public function directo(Request $request, User $destinatario, ChatService $servicio)
    {
        return redirect()->route('chat.show', $servicio->abrir($request->user(), $destinatario->id));
    }

    public function publicacion(Request $request, string $tipo, int $publicacion, ChatService $servicio)
    {
        return redirect()->route('chat.show', $servicio->desdePublicacion($request->user(), $tipo, $publicacion));
    }

    public function show(Request $request, Conversacion $chat)
    {
        $usuario = $request->user();
        abort_unless($chat->incluye($usuario), 404);

        $otraPersona = $chat->interlocutor($usuario);
        $mensajes = $chat->mensajes()->orderByDesc('id')->simplePaginate(30);

        return response()->view('chat.show', compact('chat', 'usuario', 'otraPersona', 'mensajes'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function enviar(Request $request, Conversacion $chat, ChatService $servicio)
    {
        abort_unless($chat->incluye($request->user()), 404);
        $datos = $request->validate([
            'texto' => ['required_without:gif', 'nullable', 'string', 'max:2000'],
            'gif' => ['nullable', 'file', 'max:10240'],
        ]);

        $servicio->enviar($chat, $request->user(), $datos['texto'] ?? null, $datos['gif'] ?? null);

        return redirect()->route('chat.show', $chat);
    }

    public function gif(Request $request, Conversacion $chat, Mensaje $mensaje)
    {
        abort_unless($chat->incluye($request->user()) && $mensaje->conversacion_id === $chat->id && $mensaje->gif, 404);
        $disco = Storage::disk(ArchivoService::DISCO);
        abort_unless($disco->exists($mensaje->gif), 404);

        return $disco->response($mensaje->gif, 'imagen.gif', [
            'Content-Type' => 'image/gif',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
