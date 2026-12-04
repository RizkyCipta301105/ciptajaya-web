<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $nowJakarta = now('Asia/Jakarta');
        $todayStartUtc = $nowJakarta->copy()->startOfDay()->utc();
        $todayEndUtc = $nowJakarta->copy()->endOfDay()->utc();
        $monthStartUtc = $nowJakarta->copy()->startOfMonth()->utc();
        $monthEndUtc = $nowJakarta->copy()->endOfMonth()->utc();

        $ordersTodayCount = Order::whereBetween('created_at', [$todayStartUtc, $todayEndUtc])->count();

        $revenueToday = (int) Order::whereIn('status', Order::PAID_AND_ABOVE_STATUSES)
            ->whereBetween('created_at', [$todayStartUtc, $todayEndUtc])
            ->sum('total_amount');

        $revenueMonth = (int) Order::whereIn('status', Order::PAID_AND_ABOVE_STATUSES)
            ->whereBetween('created_at', [$monthStartUtc, $monthEndUtc])
            ->sum('total_amount');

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
            'ordersTodayCount' => $ordersTodayCount,
            'revenueToday' => $revenueToday,
            'revenueMonth' => $revenueMonth,
            'statusCounts' => $statusCounts,
            'latestOrders' => $latestOrders,
        ]);
    }
}
