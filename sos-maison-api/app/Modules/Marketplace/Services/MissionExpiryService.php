<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Services\NotificationService;
use App\Modules\Marketplace\Events\MissionUpdated;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\Quote;

/**
 * Auto-expires assignments an artisan never responded to, so a particulier
 * isn't left waiting indefinitely on someone who went dark. Reopens the
 * mission and re-broadcasts it, same as a manual decline would.
 */
class MissionExpiryService
{
    public const EXPIRY_MINUTES = 30;

    public function __construct(
        private MissionService $missions,
        private NotificationService $notifications,
    ) {
    }

    /**
     * @return int number of missions reopened
     */
    public function expireStaleAssignments(): int
    {
        $stale = Mission::where('status', 'assigned')
            ->where('assigned_at', '<=', now()->subMinutes(self::EXPIRY_MINUTES))
            ->get();

        foreach ($stale as $mission) {
            Quote::where('mission_id', $mission->id)
                ->where('artisan_id', $mission->assigned_artisan_id)
                ->update(['status' => 'withdrawn']);

            $staleArtisanId = $mission->assigned_artisan_id;

            $mission->interests()->where('artisan_id', $staleArtisanId)->delete();
            $mission->update([
                'status' => 'open', 'assigned_artisan_id' => null, 'assigned_at' => null,
                'invite_released_at' => $mission->isReserved() ? now() : $mission->invite_released_at,
            ]);
            broadcast(new MissionUpdated($mission))->toOthers();

            $this->notifications->createInApp(
                $mission->particulier_id,
                'assignment_expired',
                'Votre artisan n\'a pas répondu à temps',
                'La mission a été remise en ligne pour recevoir de nouveaux devis.',
                ['mission_id' => $mission->id, 'previous_artisan_id' => $staleArtisanId]
            );

            $this->missions->notifyMatchingArtisans($mission);
        }

        return $stale->count();
    }
}
