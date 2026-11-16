<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioProject extends Model
{
    protected $fillable = ['artisan_profile_id', 'caption'];

    public function artisanProfile()
    {
        return $this->belongsTo(ArtisanProfile::class);
    }

    public function items()
    {
        return $this->hasMany(PortfolioItem::class);
    }
}
