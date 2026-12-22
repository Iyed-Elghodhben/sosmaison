<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Model;

class ArtisanProfile extends Model
{
    protected $fillable = [
        'user_id', 'company_name', 'phone', 'id_card_number', 'phone_verified_at', 'address', 'email', 'website',
        'fb_page', 'hourly_rate', 'pricing_preference', 'intervention_radius_km',
        'lat', 'lng', 'availability_status', 'rating_avg', 'rating_count',
    ];

    // Private: only the artisan's own profile endpoints make it visible.
    protected $hidden = ['id_card_number'];

    protected $casts = [
        'phone_verified_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function categories()
    {
        return $this->belongsToMany(
            ServiceCategory::class,
            'artisan_categories',
            'artisan_profile_id',
            'service_category_id'
        );
    }

    public function portfolioProjects()
    {
        return $this->hasMany(PortfolioProject::class)->latest();
    }
}
