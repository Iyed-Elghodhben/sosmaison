<?php

namespace App\Modules\Marketplace\Models;

use App\Modules\Common\Models\User;
use Illuminate\Database\Eloquent\Model;

class MissionInterest extends Model
{
    protected $fillable = ['mission_id', 'artisan_id'];

    public function mission()
    {
        return $this->belongsTo(Mission::class);
    }

    public function artisan()
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }
}
