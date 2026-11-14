<?php

namespace App\Modules\Marketplace\Models;

use App\Modules\Common\Models\User;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = ['mission_id', 'author_id', 'target_id', 'rating', 'comment', 'photo_path'];

    public function mission()
    {
        return $this->belongsTo(Mission::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function target()
    {
        return $this->belongsTo(User::class, 'target_id');
    }
}
