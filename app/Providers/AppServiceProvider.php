<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\WorkQueueService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(5)->by(Str::transliterate(
                Str::lower($request->string('email')->toString()).'|'.$request->ip()
            ));
        });

        View::composer(['layouts.storefront', 'layouts.guest', 'storefront.*'], function (BladeView $view): void {
            $shared = once(static function (): array {
                return [
                    'navCategories' => Category::active()
                        ->with(['subcategories' => fn ($query) => $query->active()])
                        ->get(),
                    'siteSettings' => Setting::pluck('value', 'key'),
                    'branches' => Branch::active()->get(),
                    'cartCount' => app(CartService::class)->itemCount(auth()->user()),
                ];
            });

            $view->with($shared);
        });

        View::composer('layouts.admin', function (BladeView $view): void {
            $queueEntries = app(WorkQueueService::class)->entries();

            $uncheckedFiles = Order::query()
                ->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
                ->whereHas('items', function ($query): void {
                    $query->whereNotNull('design_file_path')
                        ->where('design_file_path', '!=', '')
                        ->whereNull('file_review_status');
                })
                ->count();

            $view->with([
                'adminSiteName' => Setting::getValue('site_name', 'Cipta Jaya Printing'),
                'adminNavCounts' => [
                    'queue' => $queueEntries->count(),
                    'overdue' => $queueEntries->where('is_overdue', true)->count(),
                    'unchecked_files' => $uncheckedFiles,
                ],
            ]);
        });
    }
}
