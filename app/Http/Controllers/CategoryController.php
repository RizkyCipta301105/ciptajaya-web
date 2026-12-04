<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogFilterRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(CatalogFilterRequest $request): View
    {
        return $this->renderListing($request, null);
    }

    public function show(CatalogFilterRequest $request, Category $category): View
    {
        if (! $category->is_active) {
            abort(404);
        }

        $category->load(['subcategories' => fn ($query) => $query->active()]);

        return $this->renderListing($request, $category);
    }

    private function renderListing(CatalogFilterRequest $request, ?Category $category): View
    {
        $filters = $request->validated();
        $sort = $filters['sort'] ?? 'terkait';

        $categories = Category::active()
            ->with(['subcategories' => fn ($query) => $query->active()])
            ->get();

        $query = Product::active()
            ->with(['category', 'subcategory', 'priceTiers']);

        if ($category) {
            $query->where('category_id', $category->id);
        }

        if (! empty($filters['sub'])) {
            $subSlug = $filters['sub'];
            $query->whereHas('subcategory', fn (Builder $subQuery) => $subQuery->where('slug', $subSlug));
        }

        if (! empty($filters['type'])) {
            $query->where('pricing_type', $filters['type']);
        }

        if (isset($filters['min_price'])) {
            $query->where('base_price', '>=', (int) $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('base_price', '<=', (int) $filters['max_price']);
        }

        if (! empty($filters['q'])) {
            $search = '%'.trim((string) $filters['q']).'%';
            $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery
                    ->where('name', 'like', $search)
                    ->orWhere('short_description', 'like', $search)
                    ->orWhere('sku', 'like', $search);
            });
        }

        match ($sort) {
            'terbaru' => $query->latest('id'),
            'terlaris' => $query->orderByDesc('sold_count'),
            'harga_asc' => $query->orderBy('base_price'),
            'harga_desc' => $query->orderByDesc('base_price'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order'),
        };

        $products = $query->paginate(12)->withQueryString();

        $activeSubcategory = null;
        if (! empty($filters['sub']) && $category) {
            $activeSubcategory = $category->subcategories->firstWhere('slug', $filters['sub']);
        }

        return view('storefront.category', [
            'category' => $category,
            'activeSubcategory' => $activeSubcategory,
            'categories' => $categories,
            'products' => $products,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'sub' => $filters['sub'] ?? '',
                'type' => $filters['type'] ?? '',
                'min_price' => $filters['min_price'] ?? '',
                'max_price' => $filters['max_price'] ?? '',
                'sort' => $sort,
            ],
        ]);
    }
}
