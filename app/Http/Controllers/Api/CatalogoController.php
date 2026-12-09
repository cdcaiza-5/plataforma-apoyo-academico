<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrdenResenas;
use App\Http\Controllers\Controller;
use App\Http\Resources\ElementoAcademicoResource;
use App\Http\Resources\RecursoResource;
use App\Http\Resources\ResenaResource;
use App\Models\Materia;
use App\Models\Profesor;
use App\Services\ConsultaService;
use Illuminate\Http\Request;

/**
 * Consultas públicas: no requieren token (los visitantes también consultan).
 */
class CatalogoController extends Controller
{
    public function profesores(Request $request)
    {
        return ElementoAcademicoResource::collection(
            Profesor::buscar($request->query('q'))->orderBy('nombre')->paginate(20)->withQueryString()
        );
    }

    public function profesor(Profesor $profesor)
    {
        return new ElementoAcademicoResource($profesor);
    }

    public function materias(Request $request)
    {
        return ElementoAcademicoResource::collection(
            Materia::buscar($request->query('q'))->orderBy('nombre')->paginate(20)->withQueryString()
        );
    }

    public function materia(Materia $materia)
    {
        return new ElementoAcademicoResource($materia);
    }

    public function resenasProfesor(Request $request, Profesor $profesor, ConsultaService $consultas)
    {
        return ResenaResource::collection($consultas->resenas($profesor, OrdenResenas::desde($request->query('orden'))));
    }

    public function resenasMateria(Request $request, Materia $materia, ConsultaService $consultas)
    {
        return ResenaResource::collection($consultas->resenas($materia, OrdenResenas::desde($request->query('orden'))));
    }

    public function recursos(Materia $materia, ConsultaService $consultas)
    {
        return RecursoResource::collection($consultas->recursos($materia, 20));
    }
}
