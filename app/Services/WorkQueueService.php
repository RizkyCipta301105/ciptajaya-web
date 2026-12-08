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
    public const TIMEZONE = Order::TIMEZONE;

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
                // Rumus perkiraan selesai ada di model Order, sama dengan yang dilihat pelanggan.
                return [
                    'position' => $index + 1,
                    'order' => $order,
                    'paid_at' => $order->paidAtLocal(),
                    'lead_days' => $order->leadTimeDays(),
                    'due_date' => $order->estimatedCompletionDate(),
                    'is_overdue' => $order->isPastEstimate($now),
                    'files_total' => $order->items->count(),
                    'files_missing' => $order->items->reject(fn (OrderItem $item): bool => $item->hasDesignFile())->count(),
                ];
            });
    }
}
