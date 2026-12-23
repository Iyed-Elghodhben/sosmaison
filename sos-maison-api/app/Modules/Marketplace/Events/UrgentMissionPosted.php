<?php

namespace App\Modules\Marketplace\Events;

use App\Modules\Marketplace\Models\Mission;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Pushes an SOS to each nearby artisan's own channel so those with the app
 * open hear it at once (sound + alert), not only when they next open the
 * list. This per-user channel is also where FCM push will hook in later, to
 * reach artisans whose app is closed.
 */
class UrgentMissionPosted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /** @param int[] $artisanUserIds */
    public function __construct(public Mission $mission, public array $artisanUserIds)
    {
    }

    /** @return PrivateChannel[] */
    public function broadcastOn(): array
    {
        return array_map(fn (int $id) => new PrivateChannel('user.'.$id), $this->artisanUserIds);
    }

    public function broadcastAs(): string
    {
        return 'mission.sos';
    }

    public function broadcastWith(): array
    {
        return ['mission_id' => $this->mission->id];
    }
}
