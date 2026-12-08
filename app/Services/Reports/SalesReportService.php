<?php

namespace App\Services\Reports;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Laporan penjualan dari pesanan lunas (payment_status = paid).
 *
 * Tanggal transaksi memakai waktu pembayaran (paid_at). Pesanan lunas lama yang
 * tidak punya paid_at memakai waktu pesanan dibuat.
 */
class SalesReportService
{
    private const PAID_TIME = 'COALESCE(orders.paid_at, orders.created_at)';

    /**
     * @return Builder<Order>
     */
    public function paidOrders(ReportPeriod $period): Builder
    {
        return Order::query()
            ->where('orders.payment_status', Order::PAYMENT_PAID)
            ->whereRaw(self::PAID_TIME.' BETWEEN ? AND ?', [
                $period->startUtc()->toDateTimeString(),
                $period->endUtc()->toDateTimeString(),
            ]);
    }

    /**
     * @return array{orders_count: int, revenue: int, average: int}
     */
    public function summary(ReportPeriod $period): array
    {
        $totals = $this->paidOrders($period)
            ->selectRaw('COUNT(*) as orders_count, COALESCE(SUM(total_amount), 0) as revenue')
            ->toBase()
            ->first();

        $count = (int) $totals->orders_count;
        $revenue = (int) $totals->revenue;

        return [
            'orders_count' => $count,
            'revenue' => $revenue,
            'average' => $count > 0 ? (int) round($revenue / $count) : 0,
        ];
    }

    /**
     * Pengeluaran yang dicatat pada tanggal (WIB) di dalam periode, total dan per kategori.
     *
     * @return array{count: int, total: int, by_category: Collection<int, array{category: string, label: string, total: int}>}
     */
    public function expenses(ReportPeriod $period): array
    {
        $rows = Expense::query()
            ->spentBetween($period->start, $period->end)
            ->selectRaw('category, COUNT(*) as expenses_count, SUM(amount) as total')
            ->groupBy('category')
            ->toBase()
            ->get();

        $labels = Expense::categoryLabels();

        return [
            'count' => (int) $rows->sum('expenses_count'),
            'total' => (int) $rows->sum('total'),
            'by_category' => $rows
                ->map(fn (object $row): array => [
                    'category' => (string) $row->category,
                    'label' => $labels[$row->category] ?? (string) $row->category,
                    'total' => (int) $row->total,
                ])
                ->sortByDesc('total')
                ->values(),
        ];
    }

    /**
     * Waktu bayar (WIB) pesanan lunas terakhir dari semua periode, atau null kalau belum pernah ada.
     */
    public function lastPaidAt(): ?CarbonImmutable
    {
        $latest = Order::query()
            ->where('orders.payment_status', Order::PAYMENT_PAID)
            ->selectRaw('MAX('.self::PAID_TIME.') as paid_time')
            ->value('paid_time');

        return $latest === null
            ? null
            : CarbonImmutable::parse($latest, 'UTC')->setTimezone(ReportPeriod::TIMEZONE);
    }

    /**
     * Omzet per hari (WIB). Hari tanpa pesanan lunas tidak ikut.
     *
     * @return Collection<int, array{date: CarbonImmutable, orders_count: int, revenue: int}>
     */
    public function daily(ReportPeriod $period): Collection
    {
        return $this->paidOrders($period)
            ->get(['id', 'total_amount', 'paid_at', 'created_at'])
            ->groupBy(fn (Order $order): string => $this->paidDateWib($order)->toDateString())
            ->map(fn (Collection $orders, string $date): array => [
                'date' => CarbonImmutable::createFromFormat('!Y-m-d', $date, ReportPeriod::TIMEZONE),
                'orders_count' => $orders->count(),
                'revenue' => (int) $orders->sum('total_amount'),
            ])
            ->sortBy(fn (array $day): string => $day['date']->toDateString())
            ->values();
    }

    /**
     * Layanan terlaris berdasarkan omzet item (belum termasuk ongkir).
     *
     * Untuk produk meteran, units adalah jumlah lembar dan area adalah total luas (m²).
     *
     * @return Collection<int, array{name: string, unit_label: string, orders_count: int, units: int, area: float|null, revenue: int}>
     */
    public function topProducts(ReportPeriod $period): Collection
    {
        return OrderItem::query()
            ->joinSub($this->paidOrders($period)->select('orders.id'), 'paid_orders', 'paid_orders.id', '=', 'order_items.order_id')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->selectRaw('order_items.product_name as name')
            ->selectRaw('MAX(order_items.unit_label) as unit_label')
            ->selectRaw('COUNT(DISTINCT order_items.order_id) as orders_count')
            ->selectRaw('SUM(order_items.qty) as units')
            ->selectRaw("SUM(CASE WHEN order_items.pricing_type = 'meteran' THEN order_items.area * order_items.qty END) as area")
            ->selectRaw('SUM(order_items.subtotal) as revenue')
            ->orderByDesc('revenue')
            ->orderBy('order_items.product_name')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'name' => (string) $row->name,
                'unit_label' => (string) $row->unit_label,
                'orders_count' => (int) $row->orders_count,
                'units' => (int) $row->units,
                'area' => $row->area === null ? null : round((float) $row->area, 2),
                'revenue' => (int) $row->revenue,
            ]);
    }

    /**
     * Baris CSV per pesanan lunas, urut dari waktu bayar paling awal.
     *
     * @return iterable<int, array<int, string|int>>
     */
    public function exportRows(ReportPeriod $period): iterable
    {
        yield ['Tanggal bayar (WIB)', 'No. pesanan', 'Pelanggan', 'Jumlah item', 'Metode bayar', 'Total (Rp)'];

        $orders = $this->paidOrders($period)
            ->withCount('items')
            ->orderByRaw(self::PAID_TIME)
            ->orderBy('orders.id')
            ->lazy(200);

        foreach ($orders as $order) {
            yield [
                $this->paidDateWib($order)->format('Y-m-d H:i'),
                $order->order_number,
                $this->safeCsvText((string) $order->recipient_name),
                (int) $order->items_count,
                $order->paymentTypeLabel(),
                (int) $order->total_amount,
            ];
        }
    }

    private function paidDateWib(Order $order): CarbonImmutable
    {
        return CarbonImmutable::instance($order->paid_at ?? $order->created_at)->setTimezone(ReportPeriod::TIMEZONE);
    }

    /**
     * Cegah teks pelanggan dibaca sebagai rumus saat CSV dibuka di Excel atau Sheets.
     */
    private function safeCsvText(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
