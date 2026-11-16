<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PortfolioItem extends Model
{
    protected $fillable = ['artisan_profile_id', 'image_path', 'caption'];

    protected $appends = ['image_url'];

    public function artisanProfile()
    {
        return $this->belongsTo(ArtisanProfile::class);
    }

    public function getImageUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }
}
