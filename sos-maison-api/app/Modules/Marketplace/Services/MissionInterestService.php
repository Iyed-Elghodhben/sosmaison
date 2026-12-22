<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\User;
use App\Modules\Common\Services\NotificationService;
use App\Modules\Marketplace\Events\MissionUpdated;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\MissionInterest;

/**
 * Lets an artisan open a chat with the particulier before writing a full
 * devis. Any number of artisans can do so on the same open mission: each one
 * gets their own private thread (see MessageService).
 */
class MissionInterestService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function expressInterest(Mission $mission, User $artisan): Mission
    {
        if ($mission->status !== 'open') {
            throw new MissionStateException('This mission is no longer open for contact.');
        }

        if ($mission->isReservedForAnotherThan($artisan->id)) {
            throw new MissionStateException('This mission is reserved for another artisan for now.', 403);
        }

        $interest = MissionInterest::firstOrCreate([
            'mission_id' => $mission->id,
            'artisan_id' => $artisan->id,
        ]);

        if (! $interest->wasRecentlyCreated) {
            return $mission;
        }

        broadcast(new MissionUpdated($mission))->toOthers();

        $this->notifications->createInApp(
            $mission->particulier_id,
            'artisan_interested',
            'Un artisan est intéressé',
            $artisan->name.' souhaite discuter de votre mission avant de faire un devis.',
            ['mission_id' => $mission->id, 'artisan_id' => $artisan->id]
        );

        return $mission;
    }
}
