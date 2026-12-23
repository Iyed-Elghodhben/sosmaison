<?php

namespace App\Modules\Marketplace\Models;

use App\Modules\Common\Models\ServiceCategory;
use App\Modules\Common\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Mission extends Model
{
    /** How long a directly-invited artisan has the mission to themselves. */
    public const INVITE_MINUTES = 30;

    protected $fillable = [
        'particulier_id', 'service_category_id', 'description', 'photo_path', 'pricing_type',
        'budget_hours', 'budget_amount', 'status', 'is_urgent', 'sos_escalated_at', 'assigned_artisan_id', 'assigned_at', 'en_route_at',
        'stall_nudged_at', 'invited_artisan_id', 'invite_released_at', 'artisan_slot_id',
        'address', 'lat', 'lng', 'started_at', 'ended_at',
        'final_amount', 'final_amount_proposed',
    ];

    protected $appends = ['photo_url'];

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    protected $casts = [
        'is_urgent' => 'boolean',
        'sos_escalated_at' => 'datetime',
        'assigned_at' => 'datetime',
        'en_route_at' => 'datetime',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'stall_nudged_at' => 'datetime',
        'invite_released_at' => 'datetime',
    ];

    public function particulier()
    {
        return $this->belongsTo(User::class, 'particulier_id');
    }

    public function assignedArtisan()
    {
        return $this->belongsTo(User::class, 'assigned_artisan_id');
    }

    public function interests()
    {
        return $this->hasMany(MissionInterest::class);
    }

    public function invitedArtisan()
    {
        return $this->belongsTo(User::class, 'invited_artisan_id');
    }

    public function slot()
    {
        return $this->belongsTo(ArtisanSlot::class, 'artisan_slot_id');
    }

    public function serviceCategory()
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function quotes()
    {
        return $this->hasMany(Quote::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function isHourly(): bool
    {
        return $this->pricing_type === 'hourly';
    }

    /** Still exclusive to the invited artisan (see MissionInviteService). */
    public function isReserved(): bool
    {
        return $this->invited_artisan_id !== null && $this->invite_released_at === null;
    }

    public function isReservedForAnotherThan(int $artisanId): bool
    {
        return $this->isReserved() && $this->invited_artisan_id !== $artisanId;
    }

    public function inviteAnswered(): bool
    {
        return $this->interests()->where('artisan_id', $this->invited_artisan_id)->exists()
            || $this->quotes()->where('artisan_id', $this->invited_artisan_id)->where('status', 'pending')->exists();
    }

    public function participantIds(): array
    {
        return array_filter([$this->particulier_id, $this->assigned_artisan_id]);
    }

    /**
     * Whether this artisan has a private chat with the particulier: anyone
     * who tapped "Intéressé" until an artisan is assigned, then only that one.
     */
    public function hasThreadWith(int $artisanId): bool
    {
        return $this->assigned_artisan_id !== null
            ? $this->assigned_artisan_id === $artisanId
            : $this->interests()->where('artisan_id', $artisanId)->exists();
    }
}
