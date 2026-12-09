<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * El servidor verifica el rol antes de cualquier operación administrativa (RNF-03).
 */
class SoloAdministrador
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->esAdministrador()) {
            Log::channel('moderacion')->warning('Acceso administrativo denegado', [
                'usuario' => $request->user()?->id,
                'ruta' => $request->path(),
            ]);

            abort(403, 'Esta sección es solo para administradores.');
        }

        return $next($request);
    }
}
