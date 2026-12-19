<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Services\NotificationService;
use App\Modules\Marketplace\Models\Mission;

/**
 * Nudges a particulier who has pending quotes on an open mission but hasn't
 * picked one after a while — otherwise a mission with quotes can just sit
 * there forever, wasting every artisan who quoted on it. One nudge per
 * mission, ever (`stall_nudged_at`), since unlike an expired assignment this
 * mission has no status change to naturally fall out of the next sweep.
 */
class MissionStallService
{
    public const STALL_HOURS = 24;

    public function __construct(private NotificationService $notifications)
    {
    }

    /**
     * @return int number of missions nudged
     */
    public function nudgeStalled(): int
    {
        $stalled = Mission::where('status', 'open')
            ->whereNull('stall_nudged_at')
            ->where('created_at', '<=', now()->subHours(self::STALL_HOURS))
            ->whereHas('quotes', fn ($q) => $q->where('status', 'pending'))
            ->get();

        foreach ($stalled as $mission) {
            $mission->update(['stall_nudged_at' => now()]);

            $this->notifications->createInApp(
                $mission->particulier_id,
                'quotes_waiting',
                'Des devis vous attendent',
                'Vous avez des devis en attente depuis un moment — jetez-y un œil.',
                ['mission_id' => $mission->id]
            );
        }

        return $stalled->count();
    }
}
