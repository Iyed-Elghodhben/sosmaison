<?php

namespace App\Modules\Marketplace\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessagesRead implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public int $missionId, public int $artisanId, public int $readerId, public string $readAt)
    {
    }

    public function broadcastOn(): Channel
    {
        return new PrivateChannel('mission.'.$this->missionId.'.artisan.'.$this->artisanId);
    }

    public function broadcastAs(): string
    {
        return 'messages.read';
    }

    public function broadcastWith(): array
    {
        return [
            'reader_id' => $this->readerId,
            'read_at' => $this->readAt,
        ];
    }
}
