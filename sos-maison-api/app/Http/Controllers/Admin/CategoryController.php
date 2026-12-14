<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Common\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = ServiceCategory::query()->orderBy('name')->get();

        return view('admin.categories.index', ['categories' => $categories]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:255'],
        ]);

        $slug = Str::slug($data['name']);
        $original = $slug;
        $i = 1;
        while (ServiceCategory::query()->where('slug', $slug)->exists()) {
            $slug = "{$original}-{$i}";
            $i++;
        }

        ServiceCategory::create([
            'slug' => $slug,
            'name' => $data['name'],
            'icon' => $data['icon'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('status', 'Catégorie ajoutée.');
    }

    public function update(Request $request, ServiceCategory $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => $data['name'],
            'icon' => $data['icon'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Catégorie mise à jour.');
    }

    public function destroy(ServiceCategory $category)
    {
        $inUse = $category->artisanCategories()->exists() || $category->missions()->exists();

        if ($inUse) {
            return back()->withErrors([
                'delete' => "« {$category->name} » est utilisée par des artisans ou missions existants — désactivez-la plutôt que de la supprimer.",
            ]);
        }

        $category->delete();

        return back()->with('status', 'Catégorie supprimée.');
    }
}
