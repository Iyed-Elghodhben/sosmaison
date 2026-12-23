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
 * Tells everyone involved that the mission changed (timer start/stop,
 * assignment accept/decline, amount proposal/confirmation...) so they stay
 * live-synced without polling: the particulier on the mission channel, each
 * artisan on their own thread channel. Carries only the state needed to
 * describe the change — what each viewer may see differs, so clients re-fetch
 * the mission for the rest.
 */
class MissionUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Mission $mission)
    {
    }

    /** @return Channel[] */
    public function broadcastOn(): array
    {
        $name = 'mission.'.$this->mission->id;

        return $this->mission->interests()->pluck('artisan_id')
            ->push($this->mission->assigned_artisan_id)
            ->filter()
            ->unique()
            ->map(fn (int $artisanId) => new PrivateChannel($name.'.artisan.'.$artisanId))
            ->prepend(new PrivateChannel($name))
            ->values()
            ->all();
    }

    public function broadcastAs(): string
    {
        return 'mission.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'mission' => $this->mission->fresh()->only(['id', 'status', 'final_amount_proposed', 'en_route_at']),
        ];
    }
}
