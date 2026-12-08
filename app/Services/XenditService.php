<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class XenditService
{
    public function __construct(private readonly OrderPaymentService $payments) {}

    public function verifyWebhookToken(?string $incomingToken): bool
    {
        $expected = trim((string) config('xendit.webhook_token'));
        $provided = trim((string) $incomingToken);

        if ($expected === '' || $provided === '') {
            return false;
        }

        return hash_equals($expected, $provided);
    }

    public function mapInvoiceStatus(string $status): string
    {
        return match (strtoupper(trim($status))) {
            'PAID', 'SETTLED' => Order::PAYMENT_PAID,
            'EXPIRED' => Order::PAYMENT_EXPIRED,
            'FAILED' => Order::PAYMENT_FAILED,
            default => Order::PAYMENT_UNPAID,
        };
    }

    public function getOrCreateInvoiceUrl(Order $order): string
    {
        $order->load(['user', 'items']);

        $subtotal = (int) $order->items->sum('subtotal');
        $shipping = max(0, (int) ($order->shipping_cost ?? 0));
        $total = $subtotal + $shipping;

        if ($order->subtotal_amount !== $subtotal || $order->total_amount !== $total) {
            $order->update([
                'subtotal_amount' => $subtotal,
                'total_amount' => $total,
            ]);
        }

        // Yang ditagih: DP kalau pesanan wajib DP dan DP belum masuk, selain itu sisa tagihan.
        $amount = $order->nextPaymentAmount();
        if ($amount <= 0) {
            throw new RuntimeException('Pesanan ini sudah lunas.');
        }

        $isDownPayment = ! $order->isDownPaymentSettled();

        if (
            in_array($order->payment_status, [Order::PAYMENT_UNPAID, Order::PAYMENT_PARTIAL], true)
            && filled($order->payment_url)
            && (int) $order->payment_due_amount === $amount
        ) {
            return (string) $order->payment_url;
        }

        $secretKey = trim((string) config('xendit.secret_key'));
        if ($secretKey === '') {
            throw new PaymentGatewayUnavailableException('Kunci Xendit (XENDIT_SECRET_KEY) belum dikonfigurasi pada file .env.');
        }

        $hasPriorAttempts = $order->payments()->exists() || $order->payment_status === Order::PAYMENT_FAILED;
        $externalId = $hasPriorAttempts
            ? "{$order->order_number}-R".($order->payments()->count() + 1)
            : $order->order_number;

        $items = $amount !== $total
            ? [[
                'name' => Str::limit(($isDownPayment ? 'DP '.Order::DOWN_PAYMENT_PERCENT.'% pesanan ' : 'Pelunasan pesanan ').$order->order_number, 100, ''),
                'price' => $amount,
                'quantity' => 1,
            ]]
            : $order->items->map(function (OrderItem $item): array {
                $lineSubtotal = (int) $item->subtotal;
                $qty = max(1, (int) $item->qty);

                if ($lineSubtotal % $qty === 0) {
                    $unit = intdiv($lineSubtotal, $qty);
                    $label = $item->product_name.($item->variant_name ? " ({$item->variant_name})" : '');

                    return [
                        'name' => Str::limit($label, 100, ''),
                        'price' => $unit,
                        'quantity' => $qty,
                    ];
                }

                return [
                    'name' => Str::limit("{$qty}x {$item->product_name}", 100, ''),
                    'price' => $lineSubtotal,
                    'quantity' => 1,
                ];
            })->values()->all();

        if ($shipping > 0 && $amount === $total) {
            $items[] = [
                'name' => 'Ongkos Kirim',
                'price' => $shipping,
                'quantity' => 1,
            ];
        }

        $siteName = Setting::getValue('site_name', 'Cipta Jaya Printing') ?? 'Cipta Jaya Printing';
        $baseUrl = rtrim((string) config('xendit.base_url', 'https://api.xendit.co'), '/');
        $duration = max(60, (int) config('xendit.invoice_duration', 86400));

        $response = Http::withBasicAuth($secretKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post("{$baseUrl}/v2/invoices", [
                'external_id' => $externalId,
                'amount' => $amount,
                'payer_email' => (string) ($order->user?->email ?? ''),
                'description' => ($isDownPayment ? 'DP ' : 'Pembayaran ')."pesanan {$order->order_number} - {$siteName}",
                'invoice_duration' => $duration,
                'currency' => 'IDR',
                'success_redirect_url' => route('orders.show', ['order' => $order, 'payment' => 'finish']),
                'failure_redirect_url' => route('orders.show', $order),
                'customer' => [
                    'given_names' => Str::limit($order->user?->name ?: $order->recipient_name, 50, ''),
                    'email' => (string) ($order->user?->email ?? ''),
                    'mobile_number' => $this->normalizeMobileNumber((string) $order->recipient_phone),
                ],
                'items' => $items,
            ]);

        if (! $response->successful()) {
            $message = $response->json('message') ?: 'Gagal membuat invoice pembayaran Xendit.';
            throw new RuntimeException("Xendit error ({$response->status()}): {$message}");
        }

        $invoiceUrl = trim((string) $response->json('invoice_url', ''));
        $invoiceId = trim((string) $response->json('id', ''));

        if (! str_starts_with($invoiceUrl, 'https://')) {
            throw new RuntimeException('URL pembayaran Xendit tidak valid.');
        }

        $order->update([
            'payment_url' => $invoiceUrl,
            'xendit_invoice_id' => $invoiceId !== '' ? $invoiceId : null,
            'xendit_external_id' => $externalId,
            'payment_due_amount' => $amount,
            'payment_status' => (int) $order->amount_paid > 0 ? Order::PAYMENT_PARTIAL : Order::PAYMENT_UNPAID,
        ]);

        return $invoiceUrl;
    }

    /**
     * Process Xendit invoice webhook atomically and idempotently.
     *
     * @param  array<string, mixed>  $payload
     * @return array{outcome: string, order: Order}
     */
    public function handleWebhook(array $payload): array
    {
        return DB::transaction(function () use ($payload): array {
            $externalId = trim((string) ($payload['external_id'] ?? ''));
            $invoiceId = trim((string) ($payload['id'] ?? ''));

            $order = Order::query()
                ->where(function ($query) use ($externalId, $invoiceId): void {
                    $query->where('order_number', $externalId)
                        ->orWhere('xendit_external_id', $externalId);

                    if ($invoiceId !== '') {
                        $query->orWhere('xendit_invoice_id', $invoiceId);
                    }
                })
                ->lockForUpdate()
                ->first();

            if (! $order) {
                abort(404, 'Order not found.');
            }

            $order->load(['items', 'user', 'branch']);

            // Webhook ulang untuk invoice yang sudah tercatat: abaikan sebelum cek nominal.
            $paymentType = $this->buildPaymentType($payload, $order->payment_type);
            $txKey = $invoiceId !== '' ? $invoiceId : $externalId;
            $now = now();

            $alreadyRecorded = Payment::query()
                ->where('order_id', $order->id)
                ->where('provider_transaction_id', $txKey)
                ->where('status', Order::PAYMENT_PAID)
                ->exists();

            if ($order->payment_status === Order::PAYMENT_PAID || $alreadyRecorded) {
                return [
                    'outcome' => 'already_paid',
                    'order' => $order,
                ];
            }

            // Invoice bisa untuk DP, sisa, atau total. Pesanan lama tanpa payment_due_amount memakai sisa tagihan.
            $expectedTotal = (int) ($order->payment_due_amount ?: $order->recalculateTotalAmount() - (int) $order->amount_paid);

            $rawAmount = $payload['amount'] ?? null;
            if (! $this->amountsMatch($rawAmount, $expectedTotal)) {
                abort(422, 'Amount does not match order total.');
            }

            $mappedStatus = $this->mapInvoiceStatus((string) ($payload['status'] ?? 'PENDING'));
            if ($mappedStatus === Order::PAYMENT_PAID && array_key_exists('paid_amount', $payload) && $payload['paid_amount'] !== null) {
                if (! $this->amountsMatch($payload['paid_amount'], $expectedTotal)) {
                    abort(422, 'Paid amount does not match order total.');
                }
            }

            if ($mappedStatus === Order::PAYMENT_PAID) {
                $result = $this->payments->record(
                    $order,
                    $expectedTotal,
                    OrderPaymentService::METHOD_XENDIT,
                    providerTransactionId: $txKey,
                    paymentType: $paymentType,
                    rawPayload: $payload,
                );

                return [
                    'outcome' => $result['became_paid'] ? 'paid' : 'dp_paid',
                    'order' => $order,
                ];
            }

            Payment::updateOrCreate(
                [
                    'order_id' => $order->id,
                    'provider_transaction_id' => $txKey,
                ],
                [
                    'payment_type' => $paymentType,
                    'method' => OrderPaymentService::METHOD_XENDIT,
                    'gross_amount' => $expectedTotal,
                    'status' => $mappedStatus,
                    'raw_payload' => $payload,
                    'paid_at' => null,
                ],
            );

            $clearUrl = in_array($mappedStatus, [Order::PAYMENT_FAILED, Order::PAYMENT_EXPIRED], true);

            $order->update([
                // DP yang sudah masuk tidak hilang kalau invoice pelunasan kedaluwarsa atau gagal.
                'payment_status' => (int) $order->amount_paid > 0 ? Order::PAYMENT_PARTIAL : $mappedStatus,
                'payment_type' => $paymentType,
                'payment_url' => $clearUrl ? null : $order->payment_url,
                'payment_due_amount' => $clearUrl ? null : $order->payment_due_amount,
            ]);

            return [
                'outcome' => $mappedStatus,
                'order' => $order,
            ];
        });
    }

    private function amountsMatch(mixed $rawAmount, int $expectedTotal): bool
    {
        if (! is_numeric($rawAmount)) {
            return false;
        }

        $floatAmount = (float) $rawAmount;

        return abs($floatAmount - $expectedTotal) < 0.01 && (int) round($floatAmount) === $expectedTotal;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function buildPaymentType(array $payload, ?string $fallback): ?string
    {
        $method = trim((string) ($payload['payment_method'] ?? ''));
        $channel = trim((string) ($payload['payment_channel'] ?? ''));

        if ($method !== '' && $channel !== '' && strtolower($method) !== strtolower($channel)) {
            return strtolower("{$method}:{$channel}");
        }

        $single = $channel !== '' ? $channel : $method;

        return $single !== '' ? strtolower($single) : $fallback;
    }

    private function normalizeMobileNumber(string $phone): string
    {
        $digits = (string) preg_replace('/\D+/', '', $phone);
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '+62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '62')) {
            return '+'.$digits;
        }

        return '+'.$digits;
    }
}
