<?php

namespace App\Http\Controllers;

use App\Exceptions\PlataformaException;
use App\Http\Requests\ContrasenaRequest;
use App\Http\Requests\PerfilRequest;
use App\Models\User;
use App\Services\ArchivoService;
use App\Services\ConsultaService;
use App\Services\PerfilService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Solo el propietario ve y modifica su cuenta: siempre se usa $request->user(),
 * nunca un id que venga en la URL (RNF-04).
 */
class PerfilController extends Controller
{
    public function show(Request $request)
    {
        $usuario = $request->user();

        return view('perfil.show', [
            'usuario' => $usuario,
            'estadisticas' => [
                'resenas' => $usuario->resenas()->count(),
                'comentarios' => $usuario->comentarios()->count(),
                'recursos' => $usuario->recursos()->count(),
                'favoritos' => $usuario->favoritos()->count(),
            ],
        ]);
    }

    public function actualizar(PerfilRequest $request, PerfilService $servicio)
    {
        try {
            $servicio->actualizarNombre($request->user(), $request->validated('name'));
        } catch (PlataformaException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Tu nombre de usuario fue actualizado.');
    }

    public function actualizarFoto(Request $request, PerfilService $servicio)
    {
        $datos = $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ]);

        try {
            $servicio->actualizarFoto($request->user(), $datos['foto']);
        } catch (PlataformaException $e) {
            return back()->withErrors(['foto' => $e->getMessage()]);
        }

        return back()->with('exito', 'Tu foto de perfil fue actualizada.');
    }

    public function ocultarBienvenida(Request $request, PerfilService $servicio)
    {
        $servicio->ocultarBienvenida($request->user());

        return back()->with('exito', 'Ocultamos los primeros pasos. Las normas de la comunidad siguen al pie de cada página.');
    }

    public function foto(User $usuario)
    {
        $ruta = $usuario->foto_perfil;
        $disco = Storage::disk(ArchivoService::DISCO);
        abort_unless($ruta && $disco->exists($ruta), 404);

        return $disco->response($ruta, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);
    }

    public function cambiarContrasena(ContrasenaRequest $request, PerfilService $servicio)
    {
        try {
            $token = $servicio->cambiarContrasena($request->user(), $request->validated('actual'), $request->validated('password'));
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()
            ->withCookie(AutenticacionController::cookieJwt($request, $token))
            ->with('exito', 'Contraseña actualizada. Se cerró la sesión en tus otros dispositivos.');
    }

    public function historial(Request $request, ConsultaService $consultas)
    {
        $filtro = in_array($request->query('tipo'), ['resenas', 'comentarios', 'recursos'], true) ? $request->query('tipo') : 'todo';

        return view('perfil.historial', [
            'filtro' => $filtro,
            'elementos' => $consultas->historial($request->user(), $filtro, 15, max(1, (int) $request->query('page', 1))),
        ]);
    }

    public function favoritos(Request $request)
    {
        $favoritos = $request->user()->favoritos()
            ->with([
                'resena' => fn ($q) => $q->with(['autor:id,name', 'profesor:id,nombre', 'materia:id,nombre']),
                'recurso' => fn ($q) => $q->with(['materia:id,nombre'])->withCount('archivos'),
            ])
            ->latest()
            ->get()
            // Si la reseña fue eliminada, el favorito deja de mostrarse.
            ->filter(fn ($f) => $f->resena !== null || $f->recurso !== null);

        return view('perfil.favoritos', ['favoritos' => $favoritos]);
    }
}
