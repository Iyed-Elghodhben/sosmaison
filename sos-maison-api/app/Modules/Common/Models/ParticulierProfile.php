<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Model;

class ParticulierProfile extends Model
{
    protected $fillable = ['user_id', 'company_name', 'phone', 'address'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
