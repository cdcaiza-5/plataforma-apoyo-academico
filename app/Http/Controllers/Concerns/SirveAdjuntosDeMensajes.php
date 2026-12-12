<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AdjuntoMensaje;
use App\Services\ArchivoService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Respuesta HTTP de un adjunto del chat, para el participante y para la revisión
 * de un reporte. Cada controlador decide antes quién puede verlo.
 */
trait SirveAdjuntosDeMensajes
{
    protected function responderAdjunto(AdjuntoMensaje $adjunto): StreamedResponse
    {
        $disco = Storage::disk(ArchivoService::DISCO);
        abort_unless($disco->exists($adjunto->ruta), 404);

        return $disco->response($adjunto->ruta, $adjunto->nombre_original, [
            'Content-Type' => $adjunto->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $adjunto->esImagen() ? 'inline' : 'attachment');
    }
}
