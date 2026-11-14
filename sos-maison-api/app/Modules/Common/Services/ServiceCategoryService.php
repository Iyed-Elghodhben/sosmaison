<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\ServiceCategory;
use Illuminate\Support\Collection;

class ServiceCategoryService
{
    public function listActive(): Collection
    {
        return ServiceCategory::where('is_active', true)->orderBy('name')->get();
    }
}
