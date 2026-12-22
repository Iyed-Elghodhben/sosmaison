<?php

namespace App\Modules\Marketplace\Models;

use App\Modules\Common\Models\ServiceCategory;
use App\Modules\Common\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A free moment an artisan offers to nearby clients, usually at a discount. */
class ArtisanSlot extends Model
{
    protected $fillable = [
        'artisan_id', 'service_category_id', 'starts_at', 'ends_at', 'discount_percent', 'lat', 'lng', 'cancelled_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function artisan()
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }

    public function serviceCategory()
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function missions()
    {
        return $this->hasMany(Mission::class);
    }

    /** Not over, not cancelled, and no client has booked it yet. */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereNull('cancelled_at')
            ->where('ends_at', '>', now())
            ->whereDoesntHave('missions', fn ($q) => $q->whereNotNull('assigned_artisan_id'));
    }
}
