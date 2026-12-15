<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Model;

class QuoteTemplate extends Model
{
    protected $fillable = ['artisan_profile_id', 'label', 'message'];

    public function artisanProfile()
    {
        return $this->belongsTo(ArtisanProfile::class);
    }
}
