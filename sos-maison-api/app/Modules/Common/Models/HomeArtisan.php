<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Model;

class HomeArtisan extends Model
{
    protected $fillable = ['particulier_id', 'service_category_id', 'artisan_id'];

    public function artisan()
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }

    public function serviceCategory()
    {
        return $this->belongsTo(ServiceCategory::class);
    }
}
