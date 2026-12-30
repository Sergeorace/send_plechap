<?php

namespace App\Modules\Categories\Http\Controllers;

use App\Modules\Products\Models\Category;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

class CategoryController extends ApiController
{
    /** GET /categories — arborescence des catégories actives. */
    public function index(): JsonResponse
    {
        $categories = Category::whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)->orderBy('position')])
            ->orderBy('position')
            ->get();

        return $this->ok($categories->map(fn ($c) => $this->format($c)));
    }

    private function format(Category $c): array
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'icon' => $c->icon,
            'image' => $c->image_path,
            'children' => $c->children->map(fn ($ch) => $this->format($ch))->values(),
        ];
    }
}
