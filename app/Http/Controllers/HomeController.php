<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $banners = Banner::active()->get();
        $heroBanners = $banners->where('position', Banner::POSITION_HERO)->values();
        $promoBanners = $banners->where('position', Banner::POSITION_PROMO)->values();

        $categories = Category::active()
            ->with([
                'subcategories' => fn ($query) => $query->active(),
                'products' => fn ($query) => $query->active()->with(['priceTiers', 'category'])->orderBy('sort_order'),
            ])
            ->get();

        $featuredProducts = Product::active()
            ->where('is_featured', true)
            ->with(['category', 'priceTiers'])
            ->orderByDesc('sold_count')
            ->limit(10)
            ->get();

        return view('storefront.home', [
            'banners' => $heroBanners->isNotEmpty() ? $heroBanners : $banners,
            'promoBanners' => $promoBanners,
            'categories' => $categories,
            'featuredProducts' => $featuredProducts,
        ]);
    }
}
