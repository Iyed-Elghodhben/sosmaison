<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Stub for Phase 2 push notifications — stores per-user FCM tokens.
 * No logic reads/writes this yet.
 */
class Device extends Model
{
    protected $fillable = ['user_id', 'platform', 'push_token', 'is_active'];
}
