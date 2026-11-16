<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\PortfolioItem;
use App\Modules\Common\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PortfolioService
{
    public function add(User $artisan, UploadedFile $photo, ?string $caption): PortfolioItem
    {
        $profile = $artisan->artisanProfile()->firstOrFail();
        $path = $photo->store('portfolio', 'public');

        return PortfolioItem::create([
            'artisan_profile_id' => $profile->id,
            'image_path' => $path,
            'caption' => $caption,
        ]);
    }

    public function remove(User $artisan, int $itemId): void
    {
        $profile = $artisan->artisanProfile()->firstOrFail();
        $item = PortfolioItem::where('artisan_profile_id', $profile->id)->findOrFail($itemId);

        Storage::disk('public')->delete($item->image_path);
        $item->delete();
    }
}
