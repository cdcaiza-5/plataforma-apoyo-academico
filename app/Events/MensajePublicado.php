<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class MensajePublicado implements ShouldBroadcastNow
{
    public function __construct(private int $conversacionId) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('chat.'.$this->conversacionId);
    }

    public function broadcastWith(): array
    {
        return [];
    }
}
