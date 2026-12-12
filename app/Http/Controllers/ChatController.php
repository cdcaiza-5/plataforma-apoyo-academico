<?php

namespace App\Http\Controllers;

use App\Exceptions\ArchivoInvalidoException;
use App\Exceptions\PlataformaException;
use App\Http\Controllers\Concerns\SirveAdjuntosDeMensajes;
use App\Models\AdjuntoMensaje;
use App\Models\Conversacion;
use App\Models\Mensaje;
use App\Models\Reporte;
use App\Models\User;
use App\Services\ArchivoService;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    use SirveAdjuntosDeMensajes;

    public function index(Request $request)
    {
        $usuario = $request->user();
        $q = trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
        $personas = $q === '' ? collect() : User::query()
            ->whereKeyNot($usuario->id)
            ->sinBloqueo()
            ->whereLike('name', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%')
            ->orderBy('name')->orderBy('id')->limit(20)->get(['id', 'name', 'foto_perfil']);

        $chats = Conversacion::with(['primero:id,name,foto_perfil', 'segundo:id,name,foto_perfil', 'ultimoMensaje'])
            ->where('participante_a', $usuario->id)->orWhere('participante_b', $usuario->id)
            ->latest('updated_at')->orderByDesc('id')->simplePaginate(20)->withQueryString();
        // Un mensaje que el usuario ocultó al reportarlo tampoco se asoma en la vista previa.
        $ocultos = Reporte::where('user_id', $usuario->id)->where('oculta_mensaje', true)
            ->whereIn('mensaje_id', $chats->getCollection()->pluck('ultimoMensaje.id')->filter())
            ->pluck('mensaje_id')->all();

        return view('chat.index', compact('usuario', 'q', 'personas', 'chats', 'ocultos'));
    }

    public function directo(Request $request, User $destinatario, ChatService $servicio)
    {
        try {
            $chat = $servicio->abrir($request->user(), $destinatario->id);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('chat.show', $chat);
    }

    public function publicacion(Request $request, string $tipo, int $publicacion, ChatService $servicio)
    {
        try {
            $chat = $servicio->desdePublicacion($request->user(), $tipo, $publicacion);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('chat.show', $chat);
    }

    public function show(Request $request, Conversacion $chat, ChatService $servicio)
    {
        $usuario = $request->user();
        $this->exigirParticipante($servicio, $chat, $request, 'leer');

        $otraPersona = $chat->interlocutor($usuario);
        $mensajes = $chat->mensajes()->with('adjuntos')->orderByDesc('id')->simplePaginate(30);
        // Mensajes de esta página que el usuario ya reportó: id => si pidió ocultarlo.
        $reportados = Reporte::where('user_id', $usuario->id)
            ->whereIn('mensaje_id', $mensajes->getCollection()->modelKeys())
            ->pluck('oculta_mensaje', 'mensaje_id');

        $bloqueoPersonal = $servicio->bloqueoPersonal($usuario, $otraPersona);
        $puedeEnviar = $servicio->comunicacionDisponible($usuario, $otraPersona);

        return response()->view('chat.show', compact('chat', 'usuario', 'otraPersona', 'mensajes', 'reportados', 'bloqueoPersonal', 'puedeEnviar'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function cambiarBloqueo(Request $request, Conversacion $chat, ChatService $servicio)
    {
        $this->exigirParticipante($servicio, $chat, $request, 'bloquear contacto');
        $usuario = $request->user();
        $servicio->cambiarBloqueo($usuario, $chat->interlocutor($usuario), $request->isMethod('PUT'));

        return redirect()->route('chat.show', $chat);
    }

    public function enviar(Request $request, Conversacion $chat, ChatService $servicio)
    {
        $this->exigirParticipante($servicio, $chat, $request, 'escribir');
        $datos = $request->validate([
            'texto' => ['required_without_all:gif,archivos', 'nullable', 'string', 'max:2000'],
            'gif' => ['nullable', 'file', 'max:10240'],
            'archivos' => ['nullable', 'array', 'max:5'],
            'archivos.*' => ['required', 'file', 'max:10240'],
        ]);

        try {
            $servicio->enviar($chat, $request->user(), $datos['texto'] ?? null, $datos['gif'] ?? null, $datos['archivos'] ?? []);
        } catch (ArchivoInvalidoException $e) {
            return back()->withInput()->withErrors([(empty($datos['archivos']) ? 'gif' : 'archivos') => $e->getMessage()]);
        } catch (PlataformaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('chat.show', $chat);
    }

    public function adjunto(Request $request, Conversacion $chat, AdjuntoMensaje $adjunto, ChatService $servicio)
    {
        $this->exigirParticipante($servicio, $chat, $request, 'ver adjunto');
        abort_unless($chat->mensajes()->whereKey($adjunto->mensaje_id)->exists(), 404);

        return $this->responderAdjunto($adjunto);
    }

    public function gif(Request $request, Conversacion $chat, Mensaje $mensaje, ChatService $servicio)
    {
        $this->exigirParticipante($servicio, $chat, $request, 'ver GIF');
        abort_unless($mensaje->conversacion_id === $chat->id && $mensaje->gif, 404);
        $disco = Storage::disk(ArchivoService::DISCO);
        abort_unless($disco->exists($mensaje->gif), 404);

        return $disco->response($mensaje->gif, 'imagen.gif', [
            'Content-Type' => 'image/gif',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * La regla vive en el servicio (que además deja el intento en el log); aquí solo se traduce a 404.
     */
    private function exigirParticipante(ChatService $servicio, Conversacion $chat, Request $request, string $accion): void
    {
        try {
            $servicio->exigirParticipante($chat, $request->user(), $accion);
        } catch (PlataformaException $e) {
            abort($e->estadoHttp());
        }
    }
}
