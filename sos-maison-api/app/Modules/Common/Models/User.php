<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function artisanProfile()
    {
        return $this->hasOne(ArtisanProfile::class);
    }

    public function particulierProfile()
    {
        return $this->hasOne(ParticulierProfile::class);
    }

    public function isArtisan(): bool
    {
        return $this->role === 'artisan';
    }

    public function isParticulier(): bool
    {
        return $this->role === 'particulier';
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return ['role' => $this->role];
    }
}
