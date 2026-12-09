<?php


namespace App\Events;


use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;


class ReaccionesActualizadas implements ShouldBroadcastNow
{
    use Dispatchable;


    /**
     * @param  array<string, int>  $conteos  total por tipo de reacción
     */
    public function __construct(
        public string $canal,
        public int $resenaId,
        public array $conteos,
    ) {}


    public function broadcastOn(): Channel
    {
        return new Channel($this->canal);
    }
}
