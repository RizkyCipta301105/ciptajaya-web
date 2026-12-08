<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Antrean kerja: pesanan lunas yang belum siap, urut dari yang bayar paling dulu.
 */
class WorkQueueService
{
    public const TIMEZONE = 'Asia/Jakarta';

    /** @var array<int, string> */
    public const QUEUE_STATUSES = [
        Order::STATUS_PAID,
        Order::STATUS_WAITING_FILE,
        Order::STATUS_PROCESSING,
    ];

    /**
     * @return Collection<int, array{
     *     position: int,
     *     order: Order,
     *     paid_at: CarbonImmutable,
     *     lead_days: int|null,
     *     due_date: CarbonImmutable|null,
     *     is_overdue: bool,
     *     files_total: int,
     *     files_missing: int,
     * }>
     */
    public function entries(?CarbonImmutable $now = null): Collection
    {
        $now = ($now ?? CarbonImmutable::now())->setTimezone(self::TIMEZONE);

        return Order::query()
            ->where('payment_status', Order::PAYMENT_PAID)
            ->whereIn('status', self::QUEUE_STATUSES)
            ->with(['items.product:id,lead_time_days'])
            ->orderByRaw('COALESCE(paid_at, created_at)')
            ->orderBy('id')
            ->get()
            ->values()
            ->map(function (Order $order, int $index) use ($now): array {
                $paidAt = CarbonImmutable::instance($order->paid_at ?? $order->created_at)->setTimezone(self::TIMEZONE);
                $leadDays = $this->leadDays($order);
                $dueDate = $leadDays === null ? null : $paidAt->startOfDay()->addDays($leadDays);

                return [
                    'position' => $index + 1,
                    'order' => $order,
                    'paid_at' => $paidAt,
                    'lead_days' => $leadDays,
                    'due_date' => $dueDate,
                    // Lewat estimasi kalau hari perkiraan selesai sudah habis (WIB).
                    'is_overdue' => $dueDate !== null && $now->greaterThan($dueDate->endOfDay()),
                    'files_total' => $order->items->count(),
                    'files_missing' => $order->items->reject(fn (OrderItem $item): bool => $item->hasDesignFile())->count(),
                ];
            });
    }

    /**
     * Lama pengerjaan terpanjang di antara item pesanan. Null kalau semua produknya sudah dihapus.
     */
    private function leadDays(Order $order): ?int
    {
        $days = $order->items
            ->map(fn (OrderItem $item): ?int => $item->product?->lead_time_days)
            ->filter(fn (?int $days): bool => $days !== null);

        return $days->isEmpty() ? null : max(0, (int) $days->max());
    }
}
