<?php

namespace App\Models;

use App\Services\PaymentGateway;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_WAITING_FILE = 'menunggu_file';

    public const STATUS_WAITING_PAYMENT = 'menunggu_pembayaran';

    public const STATUS_PAID = 'dibayar';

    /** Masuk antrean tanpa lunas: bayar tunai saat ambil, atau DP sudah masuk. */
    public const STATUS_QUEUED = 'menunggu_dikerjakan';

    public const STATUS_PROCESSING = 'diproses';

    public const STATUS_READY_OR_SHIPPED = 'siap_diambil_dikirim';

    public const STATUS_COMPLETED = 'selesai';

    public const STATUS_CANCELLED = 'dibatalkan';

    /** @var array<int, string> */
    public const PAID_AND_ABOVE_STATUSES = [
        self::STATUS_PAID,
        self::STATUS_PROCESSING,
        self::STATUS_READY_OR_SHIPPED,
        self::STATUS_COMPLETED,
    ];

    /** Zona waktu toko, dipakai untuk tanggal bayar dan perkiraan selesai. */
    public const TIMEZONE = 'Asia/Jakarta';

    public const DELIVERY_PICKUP = 'pickup';

    public const DELIVERY_SHIPPING = 'delivery';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_FAILED = 'failed';

    public const PAYMENT_EXPIRED = 'expired';

    /** DP sudah dibayar, sisa belum. */
    public const PAYMENT_PARTIAL = 'partial';

    public const PAYMENT_METHOD_ONLINE = 'online';

    public const PAYMENT_METHOD_CASH = 'cash';

    /** DP untuk pesanan berisi produk yang dikerjakan mitra, dalam persen dari total. */
    public const DOWN_PAYMENT_PERCENT = 50;

    protected $fillable = [
        'user_id',
        'order_number',
        'status',
        'delivery_method',
        'branch_id',
        'branch_snapshot',
        'recipient_name',
        'recipient_phone',
        'shipping_address',
        'customer_notes',
        'subtotal_amount',
        'shipping_cost',
        'total_amount',
        'payment_status',
        'payment_method',
        'down_payment_amount',
        'amount_paid',
        'payment_due_amount',
        'queued_at',
        'payment_type',
        'payment_url',
        'xendit_invoice_id',
        'xendit_external_id',
        'paid_at',
        'receipt_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_amount' => 'integer',
            'shipping_cost' => 'integer',
            'total_amount' => 'integer',
            'down_payment_amount' => 'integer',
            'amount_paid' => 'integer',
            'payment_due_amount' => 'integer',
            'paid_at' => 'datetime',
            'queued_at' => 'datetime',
            'receipt_sent_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    /**
     * @return array<string, string>
     */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_WAITING_FILE => 'Menunggu File',
            self::STATUS_WAITING_PAYMENT => 'Menunggu Pembayaran',
            self::STATUS_PAID => 'Dibayar',
            self::STATUS_QUEUED => 'Menunggu Dikerjakan',
            self::STATUS_PROCESSING => 'Diproses',
            self::STATUS_READY_OR_SHIPPED => 'Siap Diambil',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function statusBadgeClass(): string
    {
        // Palet "kertas dan tinta": magenta untuk yang butuh tindakan, tinta penuh untuk siap diambil, abu untuk yang sudah selesai.
        return match ($this->status) {
            self::STATUS_WAITING_FILE => 'bg-magenta-tint text-magenta-deep border-magenta',
            self::STATUS_WAITING_PAYMENT => 'bg-paper text-ink border-stone-400',
            self::STATUS_PAID, self::STATUS_QUEUED, self::STATUS_PROCESSING => 'bg-white text-ink border-ink',
            self::STATUS_READY_OR_SHIPPED => 'bg-ink text-white border-ink',
            self::STATUS_COMPLETED => 'bg-stone-100 text-stone-700 border-stone-300',
            self::STATUS_CANCELLED => 'bg-white text-stone-600 border-stone-300',
            default => 'bg-stone-100 text-stone-700 border-stone-300',
        };
    }

    public function stepperNumber(): int
    {
        return match ($this->status) {
            self::STATUS_QUEUED, self::STATUS_PROCESSING, self::STATUS_READY_OR_SHIPPED => 4,
            self::STATUS_COMPLETED => 5,
            default => 3,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function paymentStatusLabels(): array
    {
        return [
            self::PAYMENT_UNPAID => 'Belum Dibayar',
            self::PAYMENT_PARTIAL => 'DP Dibayar',
            self::PAYMENT_PAID => 'Lunas',
            self::PAYMENT_FAILED => 'Gagal',
            self::PAYMENT_EXPIRED => 'Kedaluwarsa',
        ];
    }

    public function paymentStatusLabel(): string
    {
        return self::paymentStatusLabels()[$this->payment_status] ?? ucfirst((string) $this->payment_status);
    }

    public function paymentStatusBadgeClass(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_PAID => 'bg-ink text-white border-ink',
            self::PAYMENT_PARTIAL => 'bg-white text-ink border-ink',
            self::PAYMENT_FAILED => 'bg-magenta-tint text-magenta-deep border-magenta',
            self::PAYMENT_EXPIRED => 'bg-stone-100 text-stone-700 border-stone-300',
            default => 'bg-paper text-ink border-stone-400',
        };
    }

    public static function formatPaymentType(?string $paymentType): string
    {
        if (! $paymentType) {
            return '-';
        }

        $normalized = strtolower(trim($paymentType));
        if ($normalized === 'cash') {
            return 'Tunai';
        }

        if ($normalized === 'simulasi') {
            return 'Simulasi (demo)';
        }

        if (in_array($normalized, ['qris', 'qr_code', 'qr_code:qris', 'qris:qris'], true)) {
            return 'QRIS';
        }

        if (str_contains($normalized, ':')) {
            [$method, $channel] = explode(':', $normalized, 2);
            $channelUpper = strtoupper(str_replace('_', ' ', $channel));

            return match ($method) {
                'bank_transfer', 'virtual_account' => "Transfer Bank ({$channelUpper})",
                'ewallet' => "E-Wallet ({$channelUpper})",
                'retail_outlet' => "Gerai Retail ({$channelUpper})",
                'direct_debit' => "Direct Debit ({$channelUpper})",
                'paylater' => "PayLater ({$channelUpper})",
                'qr_code' => $channelUpper,
                'credit_card' => 'Kartu Kredit',
                default => ucwords(str_replace('_', ' ', $method))." ({$channelUpper})",
            };
        }

        return match ($normalized) {
            'bank_transfer', 'virtual_account' => 'Transfer Bank / VA',
            'ewallet' => 'E-Wallet',
            'credit_card' => 'Kartu Kredit',
            'retail_outlet' => 'Gerai Retail',
            'direct_debit' => 'Direct Debit',
            'paylater' => 'PayLater',
            default => ucwords(str_replace('_', ' ', $normalized)),
        };
    }

    public function paymentTypeLabel(): string
    {
        return self::formatPaymentType($this->payment_type);
    }

    public function canBePaid(): bool
    {
        return in_array($this->payment_status, [self::PAYMENT_UNPAID, self::PAYMENT_FAILED, self::PAYMENT_PARTIAL], true)
            && ! in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_COMPLETED], true)
            && $this->remainingAmount() > 0;
    }

    public static function downPaymentFor(int $total): int
    {
        return (int) ceil($total * self::DOWN_PAYMENT_PERCENT / 100);
    }

    public function isCashPayment(): bool
    {
        return $this->payment_method === self::PAYMENT_METHOD_CASH;
    }

    public function paymentMethodLabel(): string
    {
        if ($this->isCashPayment()) {
            return 'Tunai di toko';
        }

        return PaymentGateway::isSimulation() ? 'Online (simulasi demo)' : 'Online';
    }

    public function requiresDownPayment(): bool
    {
        return (int) $this->down_payment_amount > 0;
    }

    public function isDownPaymentSettled(): bool
    {
        return ! $this->requiresDownPayment() || (int) $this->amount_paid >= (int) $this->down_payment_amount;
    }

    public function remainingAmount(): int
    {
        return max(0, (int) $this->total_amount - (int) $this->amount_paid);
    }

    /**
     * Nominal yang ditagih pada pembayaran berikutnya: DP dulu kalau wajib DP, lalu sisanya.
     */
    public function nextPaymentAmount(): int
    {
        return $this->isDownPaymentSettled()
            ? $this->remainingAmount()
            : (int) $this->down_payment_amount - (int) $this->amount_paid;
    }

    /**
     * Pesanan boleh mulai dikerjakan: lunas, atau DP sudah masuk, atau bayar tunai saat ambil tanpa DP.
     */
    public function canEnterQueue(): bool
    {
        if ($this->requiresDownPayment()) {
            return $this->isDownPaymentSettled();
        }

        return $this->isCashPayment() || $this->isPaid();
    }

    /**
     * Waktu masuk antrean kerja (WIB). Pesanan lunas lama tanpa queued_at memakai waktu bayar.
     */
    public function queuedAtLocal(): ?CarbonImmutable
    {
        $queuedAt = $this->queued_at ?? ($this->isPaid() ? ($this->paid_at ?? $this->created_at) : null);

        return $queuedAt === null ? null : CarbonImmutable::instance($queuedAt)->setTimezone(self::TIMEZONE);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    /**
     * Waktu bayar dalam WIB. Pesanan lama tanpa paid_at memakai waktu dibuat. Null kalau belum lunas.
     */
    public function paidAtLocal(): ?CarbonImmutable
    {
        if (! $this->isPaid()) {
            return null;
        }

        return CarbonImmutable::instance($this->paid_at ?? $this->created_at)->setTimezone(self::TIMEZONE);
    }

    /**
     * Lama pengerjaan terpanjang di antara item pesanan (dari lead_time_days produk).
     * Null kalau semua produknya sudah dihapus dari katalog.
     */
    public function leadTimeDays(): ?int
    {
        $this->loadMissing('items.product:id,lead_time_days,requires_design_file');

        $days = $this->items
            ->map(fn (OrderItem $item): ?int => $item->product?->lead_time_days)
            ->filter(fn (?int $days): bool => $days !== null);

        return $days->isEmpty() ? null : max(0, (int) $days->max());
    }

    /**
     * Perkiraan selesai = tanggal masuk antrean (WIB) + lama pengerjaan terpanjang.
     * Masuk antrean = saat lunas, saat DP masuk, atau saat pesan untuk bayar tunai tanpa DP.
     * Dipakai bersama oleh antrean admin dan halaman pesanan pelanggan.
     */
    public function estimatedCompletionDate(): ?CarbonImmutable
    {
        $queuedAt = $this->queuedAtLocal();
        $leadDays = $queuedAt ? $this->leadTimeDays() : null;

        return $leadDays === null ? null : $queuedAt->startOfDay()->addDays($leadDays);
    }

    /**
     * Lewat estimasi kalau hari perkiraan selesai sudah habis (WIB).
     */
    public function isPastEstimate(?CarbonInterface $now = null): bool
    {
        $dueDate = $this->estimatedCompletionDate();
        $now = CarbonImmutable::instance($now ?? now())->setTimezone(self::TIMEZONE);

        return $dueDate !== null && $now->greaterThan($dueDate->endOfDay());
    }

    /**
     * Teks perkiraan selesai untuk pelanggan.
     */
    public function estimatedCompletionLabel(): string
    {
        return match (true) {
            $this->status === self::STATUS_CANCELLED => 'Pesanan dibatalkan',
            $this->status === self::STATUS_COMPLETED => 'Pesanan sudah selesai',
            $this->status === self::STATUS_READY_OR_SHIPPED => $this->isPickup() ? 'Sudah siap diambil' : 'Sudah siap dikirim',
            $this->queuedAtLocal() === null && $this->requiresDownPayment() => 'Dihitung setelah DP dibayar',
            $this->queuedAtLocal() === null => 'Dihitung setelah pembayaran',
            $this->estimatedCompletionDate() === null => 'Tanyakan ke toko lewat WhatsApp',
            $this->leadTimeDays() === 0 => 'Bisa ditunggu',
            default => $this->estimatedCompletionDate()->translatedFormat('l, j F Y'),
        };
    }

    /**
     * Semua file desain sudah dicek dan disetujui toko (barang tanpa file dianggap siap).
     */
    public function isReadyToPrint(): bool
    {
        $this->loadMissing('items.product:id,lead_time_days,requires_design_file');

        return $this->items->every(fn (OrderItem $item): bool => $item->isReadyToPrint());
    }

    /**
     * Majukan status dari Menunggu File begitu semua item yang wajib file sudah terpenuhi.
     */
    public function advanceFromWaitingFileIfReady(): void
    {
        if ($this->status !== self::STATUS_WAITING_FILE) {
            return;
        }

        $items = $this->items()->with('product:id,requires_design_file')->get();
        if ($items->contains(fn (OrderItem $item): bool => $item->isMissingDesignFile())) {
            return;
        }

        $nextStatus = match (true) {
            // Lunas online: Dibayar, lalu admin mengecek file sebelum memproses.
            $this->isPaid() && ! $this->isCashPayment() && ! $this->requiresDownPayment() => self::STATUS_PAID,
            // Sudah boleh dikerjakan (tunai, DP masuk, atau lunas): masuk antrean.
            $this->canEnterQueue() => self::STATUS_QUEUED,
            default => self::STATUS_WAITING_PAYMENT,
        };

        $this->update(['status' => $nextStatus]);
    }

    public function recalculateTotalAmount(): int
    {
        $this->loadMissing('items');

        $subtotal = (int) $this->items->sum('subtotal');
        $shipping = max(0, (int) ($this->shipping_cost ?? 0));

        return $subtotal + $shipping;
    }

    public function isPickup(): bool
    {
        return $this->delivery_method === self::DELIVERY_PICKUP;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderByDesc('id');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }
}
