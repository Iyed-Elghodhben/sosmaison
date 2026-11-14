<?php

namespace Database\Seeders;

use App\Modules\Common\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class ServiceCategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            ['slug' => 'plomberie', 'name' => 'Plomberie', 'icon' => 'water'],
            ['slug' => 'electricite', 'name' => 'Électricité', 'icon' => 'flash'],
            ['slug' => 'jardinage', 'name' => 'Jardinage', 'icon' => 'leaf'],
            ['slug' => 'menage', 'name' => 'Femme de ménage', 'icon' => 'sparkles'],
            ['slug' => 'menuiserie', 'name' => 'Menuiserie', 'icon' => 'hammer'],
        ];

        foreach ($categories as $category) {
            ServiceCategory::query()->updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}
