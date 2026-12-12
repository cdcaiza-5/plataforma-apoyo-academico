<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TipoSancion;
use App\Exceptions\PlataformaException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ModeracionService;
use Illuminate\Http\Request;

class UsuarioController extends Controller
{
    public function index()
    {
        return response()->view('admin.usuarios', [
            'usuarios' => User::with('sancionesVigentes')->orderBy('name')->orderBy('id')->paginate(20),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function quitarAdvertencia(Request $request, User $usuario, ModeracionService $servicio)
    {
        return $this->levantar($request, $usuario, $servicio, TipoSancion::Advertencia, "Se quitó la advertencia de {$usuario->name}.");
    }

    public function desbloquear(Request $request, User $usuario, ModeracionService $servicio)
    {
        return $this->levantar($request, $usuario, $servicio, TipoSancion::Bloqueo, "Se desbloqueó la cuenta de {$usuario->name}.");
    }

    private function levantar(Request $request, User $usuario, ModeracionService $servicio, TipoSancion $tipo, string $exito)
    {
        try {
            $servicio->levantar($request->user(), $usuario, $tipo);
        } catch (PlataformaException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', $exito);
    }
}
