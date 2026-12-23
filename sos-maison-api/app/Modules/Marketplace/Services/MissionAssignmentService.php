<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\User;
use App\Modules\Marketplace\Events\MissionUpdated;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\Quote;

class MissionAssignmentService
{
    public function __construct(private MissionInviteService $invites)
    {
    }

    public function accept(Mission $mission, User $artisan): Mission
    {
        $this->assertAssignedArtisan($mission, $artisan);

        if ($mission->status !== 'assigned') {
            throw new MissionStateException('This mission is not awaiting your acceptance.');
        }

        $mission->update(['status' => 'accepted']);
        broadcast(new MissionUpdated($mission))->toOthers();

        return $mission;
    }

    public function decline(Mission $mission, User $artisan): Mission
    {
        $this->assertAssignedArtisan($mission, $artisan);

        if ($mission->status !== 'assigned') {
            throw new MissionStateException('This mission is not awaiting your acceptance.');
        }

        Quote::where('mission_id', $mission->id)
            ->where('artisan_id', $artisan->id)
            ->update(['status' => 'withdrawn']);

        $mission->interests()->where('artisan_id', $artisan->id)->delete();
        $mission->update(['status' => 'open', 'assigned_artisan_id' => null, 'assigned_at' => null, 'en_route_at' => null]);

        // Only the invited artisan could see it: open it up, or nobody would.
        if ($mission->isReserved()) {
            $this->invites->release($mission, 'invite_declined', 'Votre artisan n\'est pas disponible');
        } else {
            broadcast(new MissionUpdated($mission))->toOthers();
        }

        return $mission;
    }

    /** Artisan is on the way: lets the client follow them live until they arrive. */
    public function enRoute(Mission $mission, User $artisan): Mission
    {
        $this->assertAssignedArtisan($mission, $artisan);

        if ($mission->status !== 'accepted') {
            throw new MissionStateException('You can only set this once the mission is accepted.');
        }

        $mission->update(['en_route_at' => now()]);
        broadcast(new MissionUpdated($mission))->toOthers();

        return $mission;
    }

    /** Arrived at the job: stops the live tracking. */
    public function arrived(Mission $mission, User $artisan): Mission
    {
        $this->assertAssignedArtisan($mission, $artisan);

        $mission->update(['en_route_at' => null]);
        broadcast(new MissionUpdated($mission))->toOthers();

        return $mission;
    }

    public function start(Mission $mission, User $artisan): Mission
    {
        $this->assertAssignedArtisan($mission, $artisan);

        if (! $mission->isHourly()) {
            throw new MissionStateException('Only hourly missions use a timer.');
        }

        if ($mission->status !== 'accepted') {
            throw new MissionStateException('Mission must be accepted before starting the timer.');
        }

        $mission->update(['status' => 'in_progress', 'started_at' => now(), 'en_route_at' => null]);
        broadcast(new MissionUpdated($mission))->toOthers();

        return $mission;
    }

    public function submitAmount(Mission $mission, User $artisan, float $amount): Mission
    {
        $this->assertAssignedArtisan($mission, $artisan);

        if ($mission->isHourly() || $mission->status !== 'pending_completion') {
            throw new MissionStateException('No amount can be submitted for this mission right now.');
        }

        $mission->update(['final_amount_proposed' => $amount]);
        broadcast(new MissionUpdated($mission))->toOthers();

        return $mission;
    }

    private function assertAssignedArtisan(Mission $mission, User $artisan): void
    {
        if ($mission->assigned_artisan_id !== $artisan->id) {
            throw new MissionStateException('You are not assigned to this mission.', 403);
        }
    }
}
