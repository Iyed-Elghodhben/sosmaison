<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\User;
use App\Modules\Common\Services\NotificationService;
use App\Modules\Marketplace\Events\MissionUpdated;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\Quote;
use Illuminate\Support\Collection;

class QuoteService
{
    public function __construct(private NotificationService $notifications)
    {
    }

    public function submit(Mission $mission, User $artisan, array $data): Quote
    {
        if ($mission->status !== 'open') {
            throw new MissionStateException('This mission is no longer open for quotes.');
        }

        if ($mission->isReservedForAnotherThan($artisan->id)) {
            throw new MissionStateException('This mission is reserved for another artisan for now.', 403);
        }

        return Quote::updateOrCreate(
            ['mission_id' => $mission->id, 'artisan_id' => $artisan->id],
            $data + ['status' => 'pending']
        );
    }

    public function mine(User $artisan): Collection
    {
        return Quote::where('artisan_id', $artisan->id)->with('mission.serviceCategory')->latest()->get();
    }

    public function withdraw(Quote $quote, User $artisan): Quote
    {
        if ($quote->artisan_id !== $artisan->id) {
            throw new MissionStateException('You do not own this quote.', 403);
        }

        if ($quote->status !== 'pending') {
            throw new MissionStateException('Only a pending quote can be withdrawn.');
        }

        $quote->update(['status' => 'withdrawn']);

        return $quote;
    }

    /**
     * Particulier accepts one quote: assigns the mission, rejects the other
     * pending quotes, and notifies the chosen artisan.
     */
    public function accept(Mission $mission, Quote $quote, User $particulier): Mission
    {
        if ($mission->particulier_id !== $particulier->id) {
            throw new MissionStateException('You do not own this mission.', 403);
        }

        if ($mission->status !== 'open') {
            throw new MissionStateException('This mission is no longer open.');
        }

        if ($quote->mission_id !== $mission->id || $quote->status !== 'pending') {
            throw new MissionStateException('This quote cannot be accepted.');
        }

        $quote->update(['status' => 'accepted']);

        Quote::where('mission_id', $mission->id)
            ->where('id', '!=', $quote->id)
            ->where('status', 'pending')
            ->update(['status' => 'rejected']);

        $mission->update([
            'status' => 'assigned',
            'assigned_artisan_id' => $quote->artisan_id,
            'assigned_at' => now(),
        ]);
        broadcast(new MissionUpdated($mission))->toOthers();

        $this->notifications->createInApp(
            $quote->artisan_id,
            'mission_assigned',
            'Vous avez été choisi pour une mission',
            $mission->description,
            ['mission_id' => $mission->id]
        );

        return $mission;
    }
}
