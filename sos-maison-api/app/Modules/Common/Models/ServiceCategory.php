<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    protected $fillable = ['slug', 'name', 'icon', 'is_active'];

    public function artisanCategories()
    {
        return $this->belongsToMany(
            ArtisanProfile::class,
            'artisan_categories',
            'service_category_id',
            'artisan_profile_id'
        );
    }

    public function missions()
    {
        return $this->hasMany(\App\Modules\Marketplace\Models\Mission::class);
    }
}
