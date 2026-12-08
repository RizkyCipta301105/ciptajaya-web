<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pembayaran online tiruan untuk demo praktikum, tanpa akun Xendit atau Midtrans.
 * Hasilnya dicatat lewat OrderPaymentService, jalur yang sama dengan pembayaran asli.
 */
class SimulatedPaymentService
{
    public const METHOD = 'simulasi';

    public const RESULT_PAID = 'berhasil';

    public const RESULT_FAILED = 'gagal';

    public const RESULT_EXPIRED = 'kedaluwarsa';

    public function __construct(private readonly OrderPaymentService $payments) {}

    public function paymentUrl(Order $order): string
    {
        $amount = $order->nextPaymentAmount();
        if ($amount <= 0) {
            throw new RuntimeException('Pesanan ini sudah lunas.');
        }

        $attempt = $order->payments()->count() + 1;
        $url = route('payment-simulation.show', $order);

        $order->update([
            'payment_url' => $url,
            'payment_due_amount' => $amount,
            'xendit_external_id' => "SIM-{$order->order_number}-{$attempt}",
            'payment_status' => (int) $order->amount_paid > 0 ? Order::PAYMENT_PARTIAL : Order::PAYMENT_UNPAID,
        ]);

        return $url;
    }

    /**
     * @return string Hasil yang diproses: berhasil, gagal, atau kedaluwarsa.
     */
    public function complete(Order $order, string $result): string
    {
        return DB::transaction(function () use ($order, $result): string {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $amount = (int) $locked->payment_due_amount;

            if ($amount <= 0 || blank($locked->payment_url)) {
                throw new RuntimeException('Tagihan simulasi ini sudah selesai. Buat tagihan baru dari halaman pesanan.');
            }

            if ($result === self::RESULT_PAID) {
                $this->payments->record(
                    $locked,
                    $amount,
                    self::METHOD,
                    providerTransactionId: (string) $locked->xendit_external_id,
                    paymentType: self::METHOD,
                );

                return $result;
            }

            $locked->update([
                // DP yang sudah masuk tidak hilang kalau tagihan berikutnya gagal.
                'payment_status' => (int) $locked->amount_paid > 0
                    ? Order::PAYMENT_PARTIAL
                    : ($result === self::RESULT_EXPIRED ? Order::PAYMENT_EXPIRED : Order::PAYMENT_FAILED),
                'payment_url' => null,
                'payment_due_amount' => null,
            ]);

            return $result;
        });
    }
}
