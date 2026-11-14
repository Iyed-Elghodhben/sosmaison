<?php

namespace App\Modules\Marketplace\Services;

use App\Modules\Common\Models\User;
use App\Modules\Marketplace\Exceptions\MissionStateException;
use App\Modules\Marketplace\Models\Mission;
use App\Modules\Marketplace\Models\Review;
use Illuminate\Support\Collection;

class ReviewService
{
    public function submit(Mission $mission, User $author, array $data): Review
    {
        if (! in_array($author->id, $mission->participantIds(), true)) {
            throw new MissionStateException('You are not a participant of this mission.', 403);
        }

        if (! in_array($mission->status, ['completed', 'reviewed'], true)) {
            throw new MissionStateException('The mission must be completed before it can be reviewed.');
        }

        if ($mission->reviews()->where('author_id', $author->id)->exists()) {
            throw new MissionStateException('You have already reviewed this mission.');
        }

        $targetId = $author->id === $mission->particulier_id
            ? $mission->assigned_artisan_id
            : $mission->particulier_id;

        $review = Review::create($data + [
            'mission_id' => $mission->id,
            'author_id' => $author->id,
            'target_id' => $targetId,
        ]);

        $this->refreshArtisanRating($targetId);
        $this->maybeCloseMission($mission);

        return $review;
    }

    public function forMission(Mission $mission): Collection
    {
        return Review::where('mission_id', $mission->id)->with(['author', 'target'])->get();
    }

    public function forUser(int $userId): Collection
    {
        return Review::where('target_id', $userId)->with('author')->latest()->get();
    }

    /**
     * Missions this user has completed but not yet reviewed as the other
     * party's reviewer. Backs both the API's reviews/pending endpoint and
     * the review.gate middleware.
     */
    public function pendingFor(int $userId): Collection
    {
        return Mission::where('status', 'completed')
            ->where(function ($query) use ($userId) {
                $query->where('particulier_id', $userId)->orWhere('assigned_artisan_id', $userId);
            })
            ->whereDoesntHave('reviews', fn ($query) => $query->where('author_id', $userId))
            ->get();
    }

    public function hasPendingMandatoryReview(int $userId): bool
    {
        return $this->pendingFor($userId)->isNotEmpty();
    }

    private function maybeCloseMission(Mission $mission): void
    {
        $reviewerIds = $mission->reviews()->pluck('author_id');
        $participantIds = $mission->participantIds();

        if (empty(array_diff($participantIds, $reviewerIds->all()))) {
            $mission->update(['status' => 'reviewed']);
        }
    }

    private function refreshArtisanRating(?int $artisanUserId): void
    {
        if (! $artisanUserId) {
            return;
        }

        $artisan = User::where('id', $artisanUserId)->where('role', 'artisan')->first();

        if (! $artisan || ! $artisan->artisanProfile) {
            return;
        }

        $reviews = $this->forUser($artisanUserId);

        $artisan->artisanProfile->update([
            'rating_avg' => $reviews->isEmpty() ? 0 : round($reviews->avg('rating'), 2),
            'rating_count' => $reviews->count(),
        ]);
    }
}
