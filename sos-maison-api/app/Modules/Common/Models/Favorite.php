<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    protected $fillable = ['particulier_id', 'artisan_id'];

    public function artisan()
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }
}
