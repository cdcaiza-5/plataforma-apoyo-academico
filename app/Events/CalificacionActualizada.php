<?php


namespace App\Events;


use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;


class CalificacionActualizada implements ShouldBroadcastNow
{
    use Dispatchable;


    public function __construct(
        public string $canal,
        public ?float $promedio,
        public int $total,
    ) {}


    public function broadcastOn(): Channel
    {
        return new Channel($this->canal);
    }
}
