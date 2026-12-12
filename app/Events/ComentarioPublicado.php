<?php


namespace App\Events;


use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;


class ComentarioPublicado implements ShouldBroadcastNow
{
    use Dispatchable;


    public function __construct(
        public string $canal,
        public int $resenaId,
        public int $comentarioId,
        public string $autor,
        public string $texto,
        public bool $anonimo = false,
    ) {}


    public function broadcastOn(): Channel
    {
        return new Channel($this->canal);
    }
}
