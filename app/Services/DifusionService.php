<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Envía eventos al servidor de WebSockets (nodo reverb).
 *
 * Falla parcial: si reverb no responde, el dato ya quedó guardado en db.
 * El aviso en vivo se pierde, pero la petición no debe fallar por eso.
 */
class DifusionService
{
    public function difundir(object $evento): void
    {
        try {
            event($evento);
        } catch (Throwable $e) {
            Log::channel('publicaciones')->warning('Falla parcial: no se pudo difundir en tiempo real', [
                'evento' => class_basename($evento),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
