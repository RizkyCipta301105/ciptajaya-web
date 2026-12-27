<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\Order;
use App\Services\CartService;
use App\Services\WorkQueueService;
use App\Support\StorefrontCache;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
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
        // Aturan kata sandi untuk daftar, reset, dan ganti kata sandi.
        Password::defaults(fn (): Password => Password::min(8)->letters()->numbers());

        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(5)->by(Str::transliterate(
                Str::lower($request->string('email')->toString()).'|'.$request->ip()
            ));
        });

        RateLimiter::for('checkout', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('design-upload', function (Request $request): Limit {
            return Limit::perMinute(15)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('payment-initiate', function (Request $request): Limit {
            return Limit::perMinute(15)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('xendit-webhook', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->ip());
        });

        View::composer(['layouts.storefront', 'layouts.guest', 'storefront.*'], function (BladeView $view): void {
            $request = request();

            $shared = once(static function () use ($request): array {
                return [
                    'navCategories' => StorefrontCache::navCategories(),
                    'siteSettings' => StorefrontCache::siteSettings(),
                    'branches' => Branch::active()->get(),
                    'cartCount' => app(CartService::class)->itemCount($request->user()),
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
                'adminSiteName' => StorefrontCache::siteSettingsArray()['site_name'] ?? 'Cipta Jaya Printing',
                'adminNavCounts' => [
                    'queue' => $queueEntries->count(),
                    'overdue' => $queueEntries->where('is_overdue', true)->count(),
                    'unchecked_files' => $uncheckedFiles,
                ],
            ]);
        });
    }
}
