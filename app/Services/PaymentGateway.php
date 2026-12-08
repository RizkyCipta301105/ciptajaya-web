<?php

namespace App\Services;

use App\Models\Order;

/**
 * Memilih gateway bayar online sesuai config('payment.gateway').
 */
class PaymentGateway
{
    public const XENDIT = 'xendit';

    public const SIMULATION = 'simulasi';

    public function __construct(
        private readonly XenditService $xendit,
        private readonly SimulatedPaymentService $simulation,
    ) {}

    /**
     * Mode simulasi hanya untuk demo di laptop. Di production selalu mati,
     * supaya tidak ada yang bisa "bayar" tanpa uang sungguhan.
     */
    public static function isSimulation(): bool
    {
        return config('payment.gateway') === self::SIMULATION
            && app()->environment(['local', 'testing']);
    }

    /**
     * URL halaman bayar untuk tagihan berikutnya (DP, sisa, atau total).
     */
    public function paymentUrl(Order $order): string
    {
        if (config('payment.gateway') === self::SIMULATION && ! self::isSimulation()) {
            throw new PaymentGatewayUnavailableException('Mode simulasi pembayaran tidak boleh dipakai di luar APP_ENV local.');
        }

        return self::isSimulation()
            ? $this->simulation->paymentUrl($order)
            : $this->xendit->getOrCreateInvoiceUrl($order);
    }
}
