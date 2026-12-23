<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\ArtisanProfile;
use App\Modules\Common\Models\User;
use App\Modules\Common\Services\ArtisanProfileService;
use App\Modules\Common\Services\HomeArtisanService;
use App\Modules\Common\Services\NotificationService;
use App\Modules\Common\Services\ParticulierProfileService;
use App\Modules\Common\Support\Geo;
use App\Modules\Marketplace\Events\MissionUpdated;
use App\Modules\Marketplace\Events\UrgentMissionPosted;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Mission;
use Illuminate\Support\Collection;

class MissionService
{
    /** Below this many comparable past missions, a range would be noise, not guidance. */
    public const PRICE_GUIDANCE_MIN_SAMPLES = 3;

    /** An SOS reaches at least this far, even past an artisan's usual radius. */
    public const SOS_RADIUS_KM = 25;

    /** An unanswered SOS auto-escalates to a wider ring after this long. */
    public const ESCALATION_MINUTES = 10;

    /** How far the one-time escalation sweep reaches. */
    public const ESCALATION_RADIUS_KM = 50;

    public function __construct(
        private NotificationService $notifications,
        private ArtisanProfileService $artisanProfiles,
        private ParticulierProfileService $particulierProfiles,
        private MessageService $messages,
        private HomeArtisanService $homeArtisans,
        private NeighbourService $neighbours,
        private SlotService $slots,
    ) {
    }

    public function create(User $particulier, array $data, ?\Illuminate\Http\UploadedFile $photo = null): Mission
    {
        unset($data['photo']);

        // Answering a free slot is a direct invite to its artisan.
        if (! empty($data['artisan_slot_id'])) {
            $slot = $this->slots->claim($data['artisan_slot_id'], $particulier);
            $data['invited_artisan_id'] = $slot->artisan_id;
            $data['service_category_id'] = $slot->service_category_id;
        }

        if ($photo) {
            $data['photo_path'] = $photo->store('missions', 'public');
        }

        // Normalise so the value is set on the returned model (the DB default
        // only kicks in on reload) and the SOS branch below can trust it.
        $data['is_urgent'] = ! empty($data['is_urgent']);

        $mission = Mission::create($data + ['particulier_id' => $particulier->id]);

        // A direct invite skips the broadcast — only the invited artisan is
        // notified, and the mission is reserved for them until it's released
        // (see MissionInviteService). It still goes through the normal open →
        // quote → accept flow unchanged (no auto-assignment).
        if ($mission->invited_artisan_id) {
            $this->notifications->createInApp(
                $mission->invited_artisan_id,
                'mission_invited',
                'Vous avez été invité pour une mission',
                $mission->description,
                ['mission_id' => $mission->id]
            );
        } elseif ($mission->is_urgent) {
            $this->alertUrgentArtisans($mission);
        } else {
            $this->notifyMatchingArtisans($mission);
        }

        return $mission;
    }

    /**
     * Instant job broadcast: rather than leaving a posted mission to be found
     * passively in "Available jobs", immediately notify every available
     * artisan whose categories and intervention radius match it, so the
     * first quote can come in as soon as possible. Public so it can also be
     * re-triggered when a stale assignment expires and the mission reopens.
     */
    public function notifyMatchingArtisans(Mission $mission): void
    {
        $matches = ArtisanProfile::whereHas(
            'categories',
            fn ($q) => $q->where('service_categories.id', $mission->service_category_id)
        )
            ->where('availability_status', 'available')
            ->where('user_id', '!=', $mission->invited_artisan_id ?? 0)
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->get()
            ->filter(fn (ArtisanProfile $p) => Geo::distanceKm($p->lat, $p->lng, $mission->lat, $mission->lng) <= $p->intervention_radius_km);

        foreach ($matches as $profile) {
            $this->notifications->createInApp(
                $profile->user_id,
                'mission_posted',
                'Nouvelle mission près de chez vous',
                $mission->description,
                ['mission_id' => $mission->id]
            );
        }
    }

    /**
     * SOS reach: every matching-category artisan within the SOS radius (or
     * their own, if wider), regardless of their availability toggle — an
     * emergency should find anyone who could possibly come. Each also gets a
     * live push on their own channel (see UrgentMissionPosted).
     */
    public function alertUrgentArtisans(Mission $mission): void
    {
        $targets = $this->matchingUrgentArtisans($mission)
            ->filter(fn (ArtisanProfile $p) => Geo::distanceKm($p->lat, $p->lng, $mission->lat, $mission->lng)
                <= max($p->intervention_radius_km, self::SOS_RADIUS_KM));

        $this->pushSos($mission, $targets);
    }

    /**
     * SOS auto-escalation: an urgent mission still open with no quote and no
     * interest after ESCALATION_MINUTES gets one wider sweep — matching-category
     * artisans the first alert couldn't reach, out to ESCALATION_RADIUS_KM — plus
     * a note to the client that the search is widening. One escalation per
     * mission (`sos_escalated_at`), so the next sweep leaves it alone.
     *
     * @return int number of missions escalated
     */
    public function escalateStaleUrgent(): int
    {
        $stale = Mission::where('is_urgent', true)
            ->where('status', 'open')
            ->whereNull('sos_escalated_at')
            ->where('created_at', '<=', now()->subMinutes(self::ESCALATION_MINUTES))
            ->whereDoesntHave('quotes')
            ->whereDoesntHave('interests')
            ->get();

        foreach ($stale as $mission) {
            $this->escalateUrgent($mission);
        }

        return $stale->count();
    }

    public function escalateUrgent(Mission $mission): void
    {
        $mission->update(['sos_escalated_at' => now()]);

        // Only artisans outside the first alert's reach but inside the wider ring,
        // so nobody is pinged twice for the same emergency.
        $targets = $this->matchingUrgentArtisans($mission)
            ->filter(function (ArtisanProfile $p) use ($mission) {
                $distance = Geo::distanceKm($p->lat, $p->lng, $mission->lat, $mission->lng);

                return $distance > max($p->intervention_radius_km, self::SOS_RADIUS_KM)
                    && $distance <= self::ESCALATION_RADIUS_KM;
            });

        $this->pushSos($mission, $targets);

        $this->notifications->createInApp(
            $mission->particulier_id,
            'sos_escalated',
            'Recherche élargie',
            'Personne n\'a encore répondu à votre urgence — nous alertons davantage d\'artisans autour de vous.',
            ['mission_id' => $mission->id]
        );
    }

    /** Every matching-category artisan with a known location, availability aside. */
    private function matchingUrgentArtisans(Mission $mission): Collection
    {
        return ArtisanProfile::whereHas(
            'categories',
            fn ($q) => $q->where('service_categories.id', $mission->service_category_id)
        )
            ->whereNotNull('lat')
            ->whereNotNull('lng')
            ->get();
    }

    /** In-app SOS notification to each target plus one live push on their channels. */
    private function pushSos(Mission $mission, Collection $targets): void
    {
        foreach ($targets as $profile) {
            $this->notifications->createInApp(
                $profile->user_id,
                'mission_sos',
                'Demande urgente près de chez vous',
                $mission->description,
                ['mission_id' => $mission->id]
            );
        }

        if ($targets->isNotEmpty()) {
            event(new UrgentMissionPosted($mission, $targets->pluck('user_id')->all()));
        }
    }

    public function mine(User $particulier): Collection
    {
        return Mission::where('particulier_id', $particulier->id)
            ->with(['serviceCategory', 'quotes.artisan', 'assignedArtisan'])
            ->latest()
            ->get();
    }

    public function find(int $id, User $viewer): Mission
    {
        $mission = Mission::with(['serviceCategory', 'quotes.artisan.artisanProfile', 'assignedArtisan', 'invitedArtisan', 'particulier', 'slot'])->findOrFail($id);

        // Quotes are between the client and each artisan: an artisan only ever
        // gets their own, never a competitor's price or contact details.
        if ($viewer->id !== $mission->particulier_id) {
            $mission->setRelation('quotes', $mission->quotes->where('artisan_id', $viewer->id)->values());
        }

        // Distance + typical response time per quote, so the particulier can
        // compare quotes at a glance. Scoped to this single mission's quote
        // list (small, bounded) — never applied to a browse/list of artisans.
        $neighbours = $this->neighbours->counts(
            $mission->quotes->pluck('artisan_id')->all(), $mission->lat, $mission->lng, $mission->particulier_id
        );

        foreach ($mission->quotes as $quote) {
            $quote->neighbour_count = $neighbours[$quote->artisan_id] ?? 0;
            $profile = $quote->artisan?->artisanProfile;
            $quote->distance_km = ($profile && $profile->lat !== null && $profile->lng !== null)
                ? round(Geo::distanceKm($profile->lat, $profile->lng, $mission->lat, $mission->lng), 1)
                : null;
            $quote->response_minutes = $this->artisanProfiles->averageResponseMinutes($quote->artisan_id);
            $quote->badges = $profile ? $this->artisanProfiles->badgesFor($profile, $quote->artisan_id) : [];
        }

        // Reliability signal for the artisan deciding whether to quote a new
        // client — scoped to this single-mission view only, never to the
        // artisan's browse/list of open missions (same cost rule as above).
        $mission->particulier_badges = $this->particulierProfiles->badgesFor($mission->particulier_id);

        if ($viewer->id === $mission->particulier_id) {
            $mission->conversations = $this->messages->conversations($mission);
            $mission->is_home_artisan = $this->homeArtisans->isKept($mission);
        } else {
            $mission->can_chat = $mission->hasThreadWith($viewer->id);
        }

        $mission->is_reserved = $mission->isReserved();
        $mission->invite_expires_at = $mission->isReserved() && ! $mission->inviteAnswered()
            ? $mission->created_at->copy()->addMinutes(Mission::INVITE_MINUTES)
            : null;

        return $mission;
    }

    /**
     * Open missions matching the artisan's own categories and intervention radius.
     * Distance is computed in PHP (haversine) rather than raw SQL trig functions
     * so this works identically on SQLite (dev) and MySQL (production).
     */
    public function openForArtisan(User $artisan): Collection
    {
        $profile = $artisan->artisanProfile()->with('categories')->firstOrFail();
        $categoryIds = $profile->categories->pluck('id');

        if ($categoryIds->isEmpty() || $profile->lat === null || $profile->lng === null) {
            return collect();
        }

        return Mission::where('status', 'open')
            ->whereIn('service_category_id', $categoryIds)
            ->where(fn ($q) => $q->whereNull('invited_artisan_id')
                ->orWhereNotNull('invite_released_at')
                ->orWhere('invited_artisan_id', $artisan->id))
            ->with('serviceCategory')
            ->get()
            ->filter(function (Mission $mission) use ($profile) {
                return Geo::distanceKm($profile->lat, $profile->lng, $mission->lat, $mission->lng)
                    <= $profile->intervention_radius_km;
            })
            ->sortByDesc('is_urgent')
            ->values();
    }

    /**
     * An artisan's finished work history — shown on their public profile
     * as proof of work, alongside any portfolio photos they've uploaded.
     * Never where the job was, for whom or for how much: anyone can see this.
     */
    public function completedByArtisan(int $artisanUserId): Collection
    {
        return Mission::where('assigned_artisan_id', $artisanUserId)
            ->whereIn('status', ['completed', 'reviewed'])
            ->with('serviceCategory')
            ->latest('ended_at')
            ->get(['id', 'service_category_id', 'description', 'ended_at'])
            ->makeHidden('photo_url');
    }

    /**
     * Typical price range for a category, from past completed missions, so a
     * particulier can post a realistic budget. Hourly guidance uses the
     * effective rate actually paid (final_amount / hours worked), not an
     * artisan's current listed rate, since that can change after the fact
     * and isn't tied to any specific past mission.
     */
    public function priceGuidance(int $categoryId, string $pricingType): array
    {
        $missions = Mission::where('service_category_id', $categoryId)
            ->where('pricing_type', $pricingType)
            ->whereIn('status', ['completed', 'reviewed'])
            ->whereNotNull('final_amount')
            ->get();

        $values = $pricingType === 'hourly'
            ? $missions
                ->filter(fn (Mission $m) => $m->started_at && $m->ended_at && $m->ended_at->gt($m->started_at))
                ->map(fn (Mission $m) => $m->final_amount / ($m->started_at->diffInSeconds($m->ended_at) / 3600))
            : $missions->pluck('final_amount');

        if ($values->count() < self::PRICE_GUIDANCE_MIN_SAMPLES) {
            return ['available' => false, 'count' => $values->count()];
        }

        return [
            'available' => true,
            'count' => $values->count(),
            'min' => round($values->min(), 2),
            'max' => round($values->max(), 2),
            'avg' => round($values->avg(), 2),
        ];
    }

    public function cancel(Mission $mission, User $particulier): Mission
    {
        $this->assertOwner($mission, $particulier);

        if ($mission->status !== 'open') {
            throw new MissionStateException('Only an open mission can be cancelled.');
        }

        $mission->update(['status' => 'cancelled']);
        broadcast(new MissionUpdated($mission))->toOthers();

        return $mission;
    }

    public function end(Mission $mission, User $particulier): Mission
    {
        $this->assertOwner($mission, $particulier);

        if ($mission->isHourly()) {
            if ($mission->status !== 'in_progress') {
                throw new MissionStateException('Mission must be in progress to end.');
            }

            $endedAt = now();
            $hours = $mission->started_at->diffInSeconds($endedAt) / 3600;
            $hourlyRate = $mission->assignedArtisan->artisanProfile->hourly_rate ?? 0;

            $mission->update([
                'ended_at' => $endedAt,
                'final_amount' => round($hours * $hourlyRate, 2),
                'status' => 'completed',
            ]);
        } else {
            if ($mission->status !== 'accepted') {
                throw new MissionStateException('Mission must be accepted to end.');
            }

            $mission->update(['ended_at' => now(), 'status' => 'pending_completion']);
        }

        broadcast(new MissionUpdated($mission))->toOthers();

        return $mission;
    }

    public function confirmAmount(Mission $mission, User $particulier): Mission
    {
        $this->assertOwner($mission, $particulier);

        if ($mission->isHourly() || $mission->status !== 'pending_completion' || $mission->final_amount_proposed === null) {
            throw new MissionStateException('No proposed amount is awaiting confirmation.');
        }

        $mission->update([
            'final_amount' => $mission->final_amount_proposed,
            'status' => 'completed',
        ]);
        broadcast(new MissionUpdated($mission))->toOthers();

        return $mission;
    }

    private function assertOwner(Mission $mission, User $particulier): void
    {
        if ($mission->particulier_id !== $particulier->id) {
            throw new MissionStateException('You do not own this mission.', 403);
        }
    }
}
