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

        // Pendapatan = pesanan lunas menurut waktu lunas, sama dengan laporan.
        $revenueToday = (int) Order::where('payment_status', Order::PAYMENT_PAID)
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$todayStartUtc, $todayEndUtc])
            ->sum('total_amount');

        $revenueMonth = (int) Order::where('payment_status', Order::PAYMENT_PAID)
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$monthStartUtc, $monthEndUtc])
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
