<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_WAITING_FILE = 'menunggu_file';

    public const STATUS_WAITING_PAYMENT = 'menunggu_pembayaran';

    public const STATUS_PAID = 'dibayar';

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

    public const DELIVERY_PICKUP = 'pickup';

    public const DELIVERY_SHIPPING = 'delivery';

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_FAILED = 'failed';

    public const PAYMENT_EXPIRED = 'expired';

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
            'paid_at' => 'datetime',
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
            self::STATUS_PROCESSING => 'Diproses',
            self::STATUS_READY_OR_SHIPPED => 'Siap Diambil/Dikirim',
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
        return match ($this->status) {
            self::STATUS_WAITING_FILE => 'bg-amber-50 text-amber-800 border-amber-200',
            self::STATUS_WAITING_PAYMENT => 'bg-blue-50 text-brand-navy border-blue-200',
            self::STATUS_PAID, self::STATUS_PROCESSING => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            self::STATUS_READY_OR_SHIPPED => 'bg-sky-50 text-sky-800 border-sky-200',
            self::STATUS_COMPLETED => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::STATUS_CANCELLED => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public function stepperNumber(): int
    {
        return match ($this->status) {
            self::STATUS_PROCESSING, self::STATUS_READY_OR_SHIPPED => 4,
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
            self::PAYMENT_PAID => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::PAYMENT_FAILED => 'bg-rose-50 text-rose-700 border-rose-200',
            self::PAYMENT_EXPIRED => 'bg-slate-100 text-slate-600 border-slate-300',
            default => 'bg-amber-50 text-amber-800 border-amber-200',
        };
    }

    public static function formatPaymentType(?string $paymentType): string
    {
        if (! $paymentType) {
            return '-';
        }

        $normalized = strtolower(trim($paymentType));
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
        return in_array($this->payment_status, [self::PAYMENT_UNPAID, self::PAYMENT_FAILED], true)
            && ! in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_COMPLETED], true);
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
