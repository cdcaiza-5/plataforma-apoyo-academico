<?php


namespace App\Events;


use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;


/**
 * Aviso a quienes tienen abierta la ficha: hay una reseña nueva.
 * $autor ya viene como "Estudiante anónimo" si la reseña es anónima.
 */
class ResenaPublicada implements ShouldBroadcastNow
{
    use Dispatchable;


    public function __construct(
        public string $canal,
        public int $resenaId,
        public string $autor,
        public int $calificacion,
    ) {}


    public function broadcastOn(): Channel
    {
        return new Channel($this->canal);
    }
}
