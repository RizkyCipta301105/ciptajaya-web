<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Antrean kerja: pesanan yang boleh dikerjakan (lunas, DP masuk, atau bayar tunai saat ambil) dan belum siap,
 * urut dari yang paling dulu masuk antrean.
 */
class WorkQueueService
{
    public const TIMEZONE = Order::TIMEZONE;

    /** @var array<int, string> */
    public const QUEUE_STATUSES = [
        Order::STATUS_PAID,
        Order::STATUS_QUEUED,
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
            // Masuk antrean: punya queued_at (tunai, DP masuk, atau lunas), atau pesanan lunas lama.
            ->where(fn ($query) => $query->whereNotNull('queued_at')->orWhere('payment_status', Order::PAYMENT_PAID))
            ->whereIn('status', self::QUEUE_STATUSES)
            ->with(['items.product:id,lead_time_days,requires_design_file'])
            ->orderByRaw('COALESCE(queued_at, paid_at, created_at)')
            ->orderBy('id')
            ->get()
            ->values()
            ->map(function (Order $order, int $index) use ($now): array {
                // Rumus perkiraan selesai ada di model Order, sama dengan yang dilihat pelanggan.
                return [
                    'position' => $index + 1,
                    'order' => $order,
                    'queued_at' => $order->queuedAtLocal(),
                    'lead_days' => $order->leadTimeDays(),
                    'due_date' => $order->estimatedCompletionDate(),
                    'is_overdue' => $order->isPastEstimate($now),
                    // Hanya item yang butuh file desain (barang ATK tidak).
                    'files_total' => $order->items->filter(fn (OrderItem $item): bool => (bool) ($item->product?->requires_design_file ?? true))->count(),
                    'files_missing' => $order->items->filter(fn (OrderItem $item): bool => $item->isMissingDesignFile())->count(),
                    'files_unchecked' => $order->items->filter(fn (OrderItem $item): bool => $item->isFileAwaitingReview())->count(),
                    'files_revision' => $order->items->filter(fn (OrderItem $item): bool => $item->needsDesignFile() && $item->needsFileRevision())->count(),
                ];
            });
    }

    /**
     * Posisi tiap pesanan di antrean, untuk ditampilkan ke pelanggan.
     *
     * @return array<int, array{position: int, total: int}> Kunci: id pesanan.
     */
    public function positions(): array
    {
        $entries = $this->entries();
        $total = $entries->count();

        return $entries
            ->mapWithKeys(fn (array $entry): array => [$entry['order']->id => ['position' => $entry['position'], 'total' => $total]])
            ->all();
    }
}
