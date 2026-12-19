<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\User;
use App\Modules\Common\Services\NotificationService;
use App\Modules\Marketplace\Events\MissionUpdated;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Mission;

/**
 * Lets an artisan open a chat with the particulier before writing a full
 * devis. Only one artisan can be "in conversation" at a time per mission —
 * messaging is 1:1 per mission (no artisan-disambiguating column on
 * `messages`), so this mirrors the existing single-slot assignment pattern
 * rather than threading multiple simultaneous conversations.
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

        if ($mission->interested_artisan_id === $artisan->id) {
            return $mission;
        }

        if ($mission->interested_artisan_id !== null) {
            throw new MissionStateException('Un autre artisan échange déjà avec ce client.');
        }

        $mission->update(['interested_artisan_id' => $artisan->id, 'interest_expressed_at' => now()]);
        broadcast(new MissionUpdated($mission))->toOthers();

        $this->notifications->createInApp(
            $mission->particulier_id,
            'artisan_interested',
            'Un artisan est intéressé',
            'Un artisan souhaite discuter de votre mission avant de faire un devis.',
            ['mission_id' => $mission->id, 'artisan_id' => $artisan->id]
        );

        return $mission;
    }
}
