<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Order;
use App\Services\WorkQueueService;
use App\Support\CacheKeys;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly WorkQueueService $queue) {}

    public function index(): View
    {
        $nowJakarta = now(Order::TIMEZONE);
        $todayWib = $nowJakarta->toDateString();

        $cachedSummary = Cache::get(CacheKeys::ADMIN_DASHBOARD_SUMMARY);
        if (is_array($cachedSummary) && ($cachedSummary['date'] ?? null) !== $todayWib) {
            Cache::forget(CacheKeys::ADMIN_DASHBOARD_SUMMARY);
        }

        /** @var array{date: string, ordersTodayCount: int, revenueToday: int, revenueMonth: int} $summary */
        $summary = Cache::remember(
            CacheKeys::ADMIN_DASHBOARD_SUMMARY,
            CacheKeys::TTL_ADMIN_DASHBOARD_SUMMARY,
            static function () use ($nowJakarta, $todayWib): array {
                $todayStartUtc = $nowJakarta->copy()->startOfDay()->utc();
                $todayEndUtc = $nowJakarta->copy()->endOfDay()->utc();
                $monthStartUtc = $nowJakarta->copy()->startOfMonth()->utc();
                $monthEndUtc = $nowJakarta->copy()->endOfMonth()->utc();

                $ordersTodayCount = Order::whereBetween('created_at', [$todayStartUtc, $todayEndUtc])->count();

                // Pendapatan = pesanan lunas menurut waktu lunas, sama dengan laporan.
                $revenueToday = (int) Order::where('payment_status', Order::PAYMENT_PAID)
                    ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$todayStartUtc, $todayEndUtc])
                    ->sum('total_amount');

                $revenueMonth = (int) Order::where('payment_status', Order::PAYMENT_PAID)
                    ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$monthStartUtc, $monthEndUtc])
                    ->sum('total_amount');

                return [
                    'date' => $todayWib,
                    'ordersTodayCount' => $ordersTodayCount,
                    'revenueToday' => $revenueToday,
                    'revenueMonth' => $revenueMonth,
                ];
            },
        );

        $monthExpenses = (int) Expense::query()
            ->spentBetween($nowJakarta->copy()->startOfMonth(), $nowJakarta->copy()->endOfMonth())
            ->sum('amount');

        $monthGrossProfit = $summary['revenueMonth'] - $monthExpenses;

        $queueEntries = $this->queue->entries($nowJakarta->toImmutable());
        $queueTotal = $queueEntries->count();
        $overdueCount = $queueEntries->where('is_overdue', true)->count();

        $urgentQueueEntries = $queueEntries
            ->sortBy(fn (array $entry): array => [$entry['is_overdue'] ? 0 : 1, $entry['position']])
            ->take(6)
            ->values();

        $uncheckedFileOrders = Order::query()
            ->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
            ->whereHas('items', function ($query): void {
                $query->whereNotNull('design_file_path')
                    ->where('design_file_path', '!=', '')
                    ->whereNull('file_review_status');
            })
            ->with(['items.product:id,requires_design_file'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $unpaidReadyOrders = Order::query()
            ->where('status', Order::STATUS_READY_OR_SHIPPED)
            ->where('payment_status', '!=', Order::PAYMENT_PAID)
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $rawCounts = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = collect(Order::statusLabels())->map(fn (string $label, string $key): array => [
            'key' => $key,
            'label' => $label,
            'count' => (int) ($rawCounts[$key] ?? 0),
        ]);

        $latestOrders = Order::with('user')
            ->withCount('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'todayLabel' => $nowJakarta->translatedFormat('l, j F Y'),
            'todayDate' => $nowJakarta->copy()->startOfDay(),
            'ordersTodayCount' => $summary['ordersTodayCount'],
            'revenueToday' => $summary['revenueToday'],
            'revenueMonth' => $summary['revenueMonth'],
            'monthExpenses' => $monthExpenses,
            'monthGrossProfit' => $monthGrossProfit,
            'queueTotal' => $queueTotal,
            'overdueCount' => $overdueCount,
            'urgentQueueEntries' => $urgentQueueEntries,
            'uncheckedFileOrders' => $uncheckedFileOrders,
            'unpaidReadyOrders' => $unpaidReadyOrders,
            'statusCounts' => $statusCounts,
            'latestOrders' => $latestOrders,
        ]);
    }
}
