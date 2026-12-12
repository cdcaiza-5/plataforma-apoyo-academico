<?php

namespace App\Http\Controllers;

use App\Models\Comentario;
use App\Services\PresenciaService;
use Illuminate\Http\Request;

class PresenciaController extends Controller
{
    public function index(Request $request, PresenciaService $presencia)
    {
        $presencia->registrar($request->user(), $request->attributes->get('jwt'));

        return response()->view('usuarios-en-linea', [
            'usuarios' => $presencia->usuariosEnLinea()
                ->orderBy('name')->orderBy('id')
                ->paginate(20, ['id', 'name', 'foto_perfil']),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function actualizar(Request $request, PresenciaService $presencia)
    {
        $datos = $request->validate([
            'comentarios' => ['sometimes', 'array', 'max:500'],
            'comentarios.*' => ['integer', 'min:1'],
        ]);

        $presencia->registrar($request->user(), $request->attributes->get('jwt'));

        return response()->json([
            'en_linea' => Comentario::whereKey($datos['comentarios'] ?? [])
                ->where('anonimo', false)
                ->whereHas('resena')
                ->whereIn('user_id', $presencia->usuariosEnLinea()->select('users.id'))
                ->pluck('id'),
        ])->header('Cache-Control', 'private, no-store');
    }
}
