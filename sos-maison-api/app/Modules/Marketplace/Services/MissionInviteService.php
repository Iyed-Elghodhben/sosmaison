<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\User;
use App\Modules\Common\Services\NotificationService;
use App\Modules\Marketplace\Events\MissionUpdated;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Mission;

/**
 * A direct invite reserves the mission for one artisan. It is released to
 * everyone if they don't answer in time (quote or chat), say they're not
 * available, or if the particulier decides not to wait.
 */
class MissionInviteService
{
    public function __construct(
        private MissionService $missions,
        private NotificationService $notifications,
    ) {
    }

    public function decline(Mission $mission, User $artisan): Mission
    {
        if ($mission->invited_artisan_id !== $artisan->id) {
            throw new MissionStateException('You were not invited to this mission.', 403);
        }

        $this->assertReserved($mission);
        $this->release($mission, 'invite_declined', 'Votre artisan n\'est pas disponible');

        return $mission;
    }

    public function openToAll(Mission $mission, User $particulier): Mission
    {
        if ($mission->particulier_id !== $particulier->id) {
            throw new MissionStateException('You do not own this mission.', 403);
        }

        $this->assertReserved($mission);
        $this->release($mission);

        return $mission;
    }

    /**
     * @return int number of missions released
     */
    public function releaseUnanswered(): int
    {
        $unanswered = Mission::where('status', 'open')
            ->whereNotNull('invited_artisan_id')
            ->whereNull('invite_released_at')
            ->where('created_at', '<=', now()->subMinutes(Mission::INVITE_MINUTES))
            ->get()
            ->reject(fn (Mission $mission) => $mission->inviteAnswered());

        foreach ($unanswered as $mission) {
            $this->release($mission, 'invite_expired', 'Votre artisan n\'a pas répondu à temps');
        }

        return $unanswered->count();
    }

    /** With a title, also tells the particulier why it was released. */
    public function release(Mission $mission, ?string $type = null, ?string $title = null): void
    {
        $mission->update(['invite_released_at' => now()]);
        broadcast(new MissionUpdated($mission))->toOthers();

        if ($type) {
            $this->notifications->createInApp(
                $mission->particulier_id,
                $type,
                $title,
                'Votre mission est maintenant proposée à tous les artisans proches.',
                ['mission_id' => $mission->id, 'artisan_id' => $mission->invited_artisan_id]
            );
        }

        $this->missions->notifyMatchingArtisans($mission);
    }

    private function assertReserved(Mission $mission): void
    {
        if ($mission->status !== 'open' || ! $mission->isReserved()) {
            throw new MissionStateException('This mission is already open to everyone.');
        }
    }
}
