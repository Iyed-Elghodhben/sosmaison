<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\Favorite;
use App\Modules\Common\Models\HomeArtisan;
use App\Modules\Common\Models\User;
use App\Modules\Common\Services\NotificationService;
use App\Modules\Common\Support\Geo;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\ArtisanSlot;
use App\Modules\Marketplace\Models\Mission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * "Fill empty hours": an artisan offers a free moment, nearby clients see it
 * and contact them through a normal direct invite (see MissionInviteService).
 */
class SlotService
{
    public const MAX_ACTIVE = 5;
    public const NEARBY_LIMIT = 10;

    public function __construct(private NotificationService $notifications)
    {
    }

    public function create(User $artisan, array $data): array
    {
        $profile = $artisan->artisanProfile()->with('categories')->firstOrFail();

        if ($profile->lat === null || $profile->lng === null) {
            throw new MissionStateException('Set your position in your profile first, so nearby clients can find you.');
        }

        if (! $profile->categories->contains('id', $data['service_category_id'])) {
            throw new MissionStateException('This trade is not in your profile.');
        }

        // Stored in the app's timezone whatever offset the client sent.
        $startsAt = Carbon::parse($data['starts_at'])->setTimezone(config('app.timezone'));
        $endsAt = Carbon::parse($data['ends_at'])->setTimezone(config('app.timezone'));

        $active = ArtisanSlot::available()->where('artisan_id', $artisan->id)->get();

        if ($active->count() >= self::MAX_ACTIVE) {
            throw new MissionStateException('You already have '.self::MAX_ACTIVE.' free slots online.');
        }

        if ($active->contains(fn (ArtisanSlot $s) => $s->starts_at < $endsAt && $s->ends_at > $startsAt)) {
            throw new MissionStateException('You already have a free slot at that time.');
        }

        $slot = ArtisanSlot::create([
            'artisan_id' => $artisan->id,
            'service_category_id' => $data['service_category_id'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'discount_percent' => $data['discount_percent'] ?? 0,
            'lat' => $profile->lat,
            'lng' => $profile->lng,
        ]);

        $this->notifyFollowers($slot, $artisan);

        return $this->present($slot);
    }

    /** The artisan's own free slots, or those shown on their public profile. */
    public function forArtisan(int $artisanId): Collection
    {
        return ArtisanSlot::available()
            ->where('artisan_id', $artisanId)
            ->orderBy('starts_at')
            ->get()
            ->map(fn (ArtisanSlot $slot) => $this->present($slot));
    }

    public function cancel(User $artisan, int $id): void
    {
        ArtisanSlot::where('artisan_id', $artisan->id)->findOrFail($id)->update(['cancelled_at' => now()]);
    }

    /**
     * Soonest first, within each artisan's own intervention radius. Without a
     * place, looks around the client's last mission; `location` is null when
     * there is none either, so the app can ask for one.
     */
    public function nearby(User $client, ?float $lat = null, ?float $lng = null): array
    {
        $location = $lat !== null && $lng !== null
            ? ['lat' => $lat, 'lng' => $lng, 'address' => null]
            : Mission::where('particulier_id', $client->id)->latest('id')->first()?->only(['lat', 'lng', 'address']);

        if (! $location) {
            return ['location' => null, 'slots' => []];
        }

        $slots = ArtisanSlot::available()
            ->where('artisan_id', '!=', $client->id)
            ->whereHas('artisan', fn ($q) => $q->where('role', 'artisan'))
            ->with(['serviceCategory', 'artisan.artisanProfile'])
            ->orderBy('starts_at')
            ->get()
            ->each(function (ArtisanSlot $slot) use ($location) {
                $slot->distance_km = round(Geo::distanceKm($location['lat'], $location['lng'], $slot->lat, $slot->lng), 1);
            })
            ->filter(fn (ArtisanSlot $slot) => $slot->distance_km <= ($slot->artisan->artisanProfile?->intervention_radius_km ?? 0))
            ->take(self::NEARBY_LIMIT)
            ->map(fn (ArtisanSlot $slot) => $this->present($slot))
            ->values();

        return ['location' => $location, 'slots' => $slots];
    }

    /** The slot a client is asking for, if it's still free. */
    public function claim(int $slotId, User $client): ArtisanSlot
    {
        $slot = ArtisanSlot::available()->where('artisan_id', '!=', $client->id)->find($slotId);

        if (! $slot) {
            throw new MissionStateException('This slot is no longer available.');
        }

        return $slot;
    }

    /** Only clients who chose to follow this artisan, never everyone nearby. */
    private function notifyFollowers(ArtisanSlot $slot, User $artisan): void
    {
        $title = $slot->discount_percent
            ? "{$artisan->name} a un créneau libre à -{$slot->discount_percent} %"
            : "{$artisan->name} a un créneau libre";

        HomeArtisan::where('artisan_id', $artisan->id)->pluck('particulier_id')
            ->merge(Favorite::where('artisan_id', $artisan->id)->pluck('particulier_id'))
            ->unique()
            ->each(fn (int $clientId) => $this->notifications->createInApp(
                $clientId,
                'artisan_slot',
                $title,
                'Voir l\'horaire et le contacter.',
                ['slot_id' => $slot->id, 'artisan_id' => $artisan->id]
            ));
    }

    private function present(ArtisanSlot $slot): array
    {
        $profile = $slot->artisan->artisanProfile;

        return [
            'id' => $slot->id,
            'category' => $slot->serviceCategory->only(['id', 'slug', 'name', 'icon']),
            'artisan' => [
                'id' => $slot->artisan->id,
                'name' => $slot->artisan->name,
                'rating_avg' => $profile?->rating_avg,
                'rating_count' => $profile?->rating_count ?? 0,
            ],
            'starts_at' => $slot->starts_at,
            'ends_at' => $slot->ends_at,
            'discount_percent' => $slot->discount_percent,
            'distance_km' => $slot->distance_km,
        ];
    }
}
