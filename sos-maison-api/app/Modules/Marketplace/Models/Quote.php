<?php

namespace App\Modules\Marketplace\Models;

use App\Modules\Common\Models\User;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    protected $fillable = [
        'mission_id', 'artisan_id', 'amount', 'proposed_hourly_rate', 'message', 'status',
    ];

    public function mission()
    {
        return $this->belongsTo(Mission::class);
    }

    public function artisan()
    {
        return $this->belongsTo(User::class, 'artisan_id');
    }
}
