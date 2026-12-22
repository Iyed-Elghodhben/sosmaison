<?php

namespace App\Modules\Marketplace\Events;

use App\Modules\Marketplace\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Message $message, public int $artisanId)
    {
    }

    public function broadcastOn(): Channel
    {
        return new PrivateChannel('mission.'.$this->message->mission_id.'.artisan.'.$this->artisanId);
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'message' => $this->message->load(['sender', 'receiver']),
        ];
    }
}
