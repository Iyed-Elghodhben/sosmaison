<?php

namespace App\Modules\Marketplace\Events;

use App\Modules\Marketplace\Models\Mission;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Pushes the mission's fresh state to its private channel so both
 * participants stay live-synced (timer start/stop, assignment
 * accept/decline, amount proposal/confirmation...) without polling.
 */
class MissionUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Mission $mission)
    {
    }

    public function broadcastOn(): Channel
    {
        return new PrivateChannel('mission.'.$this->mission->id);
    }

    public function broadcastAs(): string
    {
        return 'mission.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'mission' => $this->mission->fresh(['serviceCategory', 'quotes.artisan', 'assignedArtisan', 'interestedArtisan', 'particulier']),
        ];
    }
}
