<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PlataformaException;
use App\Http\Controllers\Controller;
use App\Models\Comentario;
use App\Models\Resena;
use App\Services\ModeracionService;
use Illuminate\Http\Request;

/**
 * Retiro directo de contenido ajeno desde las tarjetas (solo administradores).
 */
class ModeracionController extends Controller
{
    public function retirarResena(Request $request, Resena $resena, ModeracionService $servicio)
    {
        try {
            $servicio->retirarResena($request->user(), $resena);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'La reseña fue retirada por moderación.');
    }

    public function retirarComentario(Request $request, Comentario $comentario, ModeracionService $servicio)
    {
        try {
            $servicio->retirarComentario($request->user(), $comentario);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'El comentario fue retirado por moderación.');
    }
}
