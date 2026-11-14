<?php

namespace App\Modules\Common\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceCategory extends Model
{
    protected $fillable = ['slug', 'name', 'icon', 'is_active'];
}
