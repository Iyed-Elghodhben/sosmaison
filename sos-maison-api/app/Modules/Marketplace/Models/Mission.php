<?php

namespace App\Modules\Marketplace\Models;

use App\Modules\Common\Models\ServiceCategory;
use App\Modules\Common\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Mission extends Model
{
    protected $fillable = [
        'particulier_id', 'service_category_id', 'description', 'photo_path', 'pricing_type',
        'budget_hours', 'budget_amount', 'status', 'assigned_artisan_id', 'assigned_at',
        'interested_artisan_id', 'interest_expressed_at', 'stall_nudged_at', 'invited_artisan_id',
        'address', 'lat', 'lng', 'started_at', 'ended_at',
        'final_amount', 'final_amount_proposed',
    ];

    protected $appends = ['photo_url'];

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    protected $casts = [
        'assigned_at' => 'datetime',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'interest_expressed_at' => 'datetime',
        'stall_nudged_at' => 'datetime',
    ];

    public function particulier()
    {
        return $this->belongsTo(User::class, 'particulier_id');
    }

    public function assignedArtisan()
    {
        return $this->belongsTo(User::class, 'assigned_artisan_id');
    }

    public function interestedArtisan()
    {
        return $this->belongsTo(User::class, 'interested_artisan_id');
    }

    public function invitedArtisan()
    {
        return $this->belongsTo(User::class, 'invited_artisan_id');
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

    public function participantIds(): array
    {
        return array_filter([$this->particulier_id, $this->assigned_artisan_id ?? $this->interested_artisan_id]);
    }
}
