<?php


namespace App\Events;


use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;


class RecursoPublicado implements ShouldBroadcastNow
{
    use Dispatchable;


    public function __construct(
        public string $canal,
        public int $recursoId,
        public string $titulo,
    ) {}


    public function broadcastOn(): Channel
    {
        return new Channel($this->canal);
    }
}
