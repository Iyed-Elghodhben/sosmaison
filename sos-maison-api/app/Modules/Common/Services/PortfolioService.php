<?php

namespace App\Modules\Common\Services;

use App\Modules\Common\Models\PortfolioItem;
use App\Modules\Common\Models\PortfolioProject;
use App\Modules\Common\Models\User;
use Illuminate\Support\Facades\Storage;

class PortfolioService
{
    /**
     * @param  \Illuminate\Http\UploadedFile[]  $photos
     */
    public function addProject(User $artisan, array $photos, ?string $caption): PortfolioProject
    {
        $profile = $artisan->artisanProfile()->firstOrFail();

        $project = PortfolioProject::create([
            'artisan_profile_id' => $profile->id,
            'caption' => $caption,
        ]);

        foreach ($photos as $photo) {
            $project->items()->create(['image_path' => $photo->store('portfolio', 'public')]);
        }

        return $project->load('items');
    }

    public function removeProject(User $artisan, int $projectId): void
    {
        $profile = $artisan->artisanProfile()->firstOrFail();
        $project = PortfolioProject::where('artisan_profile_id', $profile->id)->with('items')->findOrFail($projectId);

        foreach ($project->items as $item) {
            Storage::disk('public')->delete($item->image_path);
        }

        $project->delete();
    }

    public function removeItem(User $artisan, int $itemId): void
    {
        $profile = $artisan->artisanProfile()->firstOrFail();
        $item = PortfolioItem::whereHas('project', fn ($q) => $q->where('artisan_profile_id', $profile->id))
            ->findOrFail($itemId);

        Storage::disk('public')->delete($item->image_path);
        $item->delete();
    }
}
