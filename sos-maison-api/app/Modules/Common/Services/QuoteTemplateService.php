<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\QuoteTemplate;
use App\Modules\Common\Models\User;
use Illuminate\Support\Collection;

class QuoteTemplateService
{
    public function list(User $artisan): Collection
    {
        $profile = $artisan->artisanProfile()->firstOrFail();

        return QuoteTemplate::where('artisan_profile_id', $profile->id)->latest()->get();
    }

    public function create(User $artisan, array $data): QuoteTemplate
    {
        $profile = $artisan->artisanProfile()->firstOrFail();

        return QuoteTemplate::create($data + ['artisan_profile_id' => $profile->id]);
    }

    public function delete(User $artisan, int $id): void
    {
        $profile = $artisan->artisanProfile()->firstOrFail();

        QuoteTemplate::where('artisan_profile_id', $profile->id)->findOrFail($id)->delete();
    }
}
