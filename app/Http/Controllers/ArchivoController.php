<?php

namespace App\Http\Controllers;

use App\Models\Archivo;
use App\Services\ArchivoService;
use Illuminate\Support\Facades\Storage;

/**
 * Los archivos viven en el disco privado: solo se entregan por aquí,
 * y solo si su publicación sigue visible.
 */
class ArchivoController extends Controller
{
    public function ver(Archivo $archivo)
    {
        abort_unless($archivo->publicacionVisible(), 404);

        return Storage::disk(ArchivoService::DISCO)->response($archivo->ruta, $archivo->nombre_original, [
            'Content-Type' => $archivo->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function descargar(Archivo $archivo)
    {
        abort_unless($archivo->publicacionVisible(), 404);

        return Storage::disk(ArchivoService::DISCO)->download($archivo->ruta, $archivo->nombre_original, [
            'Content-Type' => $archivo->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
