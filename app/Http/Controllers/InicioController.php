<?php

namespace App\Http\Controllers;

use App\Models\Materia;
use App\Models\Profesor;
use App\Models\Resena;
use App\Services\ConsultaService;
use App\Services\PerfilService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class InicioController extends Controller
{
    public function index(Request $request, ConsultaService $consultas, PerfilService $perfil)
    {
        $usuario = $request->user();

        return view('inicio', [
            'primerosPasos' => $usuario ? $perfil->primerosPasos($usuario) : null,
            'mejoresProfesores' => Profesor::activos()->where('total_resenas', '>', 0)
                ->orderByDesc('promedio')->orderByDesc('total_resenas')->limit(4)->get(),
            'mejoresMaterias' => Materia::activos()->where('total_resenas', '>', 0)
                ->orderByDesc('promedio')->orderByDesc('total_resenas')->limit(4)->get(),
            'recientes' => Resena::with(['autor:id,name', 'profesor:id,nombre', 'materia:id,nombre'])
                ->latest()->limit(6)->get(),
            'totales' => $consultas->totales(),
        ]);
    }

    /**
     * Búsqueda por nombre en ambos catálogos (RF-04).
     */
    public function buscar(Request $request)
    {
        $q = trim((string) $request->query('q'));

        return view('buscar', [
            'q' => $q,
            'profesores' => $q === '' ? collect() : Profesor::buscar($q)->orderByDesc('activo')->orderBy('nombre')->limit(24)->get(),
            'materias' => $q === '' ? collect() : Materia::buscar($q)->orderByDesc('activo')->orderBy('nombre')->limit(24)->get(),
        ]);
    }

    /**
     * Qué nodo atiende y si la base de datos responde (como la ruta / de la referencia).
     */
    public function estado()
    {
        $nodo = gethostname();

        try {
            // Enviamos una consulta al nodo db, por la red
            DB::scalar('select 1');
            $estadoDb = 'Funcionando: PostgreSQL';
        } catch (Throwable $e) {
            // db no responde: no rompemos la página, solo informamos. La página es
            // pública: ni la versión ni el mensaje del error (puede nombrar host o
            // usuario de la base) salen de aquí; el detalle queda en el log.
            Log::error('Estado: la base de datos no responde', ['error' => $e::class]);
            $estadoDb = 'Caído';
        }

        return response("Servidor web (app): funcionando en el nodo {$nodo}\nBase de datos (db): {$estadoDb}\n")
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
