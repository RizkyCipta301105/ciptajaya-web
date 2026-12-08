<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymentGateway;
use App\Services\PaymentGatewayUnavailableException;
use App\Services\ReceiptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PaymentController extends Controller
{
    public function pay(Order $order, PaymentGateway $gateway): JsonResponse
    {
        Gate::authorize('pay', $order);

        if (! $order->canBePaid()) {
            return response()->json([
                'message' => 'Pesanan ini sudah dibayar atau tidak dapat dibayar lagi.',
            ], 422);
        }

        try {
            $paymentUrl = $gateway->paymentUrl($order);

            return response()->json([
                'payment_url' => $paymentUrl,
                'order_number' => $order->order_number,
            ]);
        } catch (PaymentGatewayUnavailableException $exception) {
            // Pesan teknisnya untuk log, pelanggan cukup tahu pilihan lainnya.
            Log::warning($exception->getMessage(), ['order_number' => $order->order_number]);

            return response()->json([
                'message' => 'Pembayaran online sedang tidak tersedia. Kamu tetap bisa bayar tunai di toko, atau tanyakan ke toko lewat WhatsApp.',
            ], 503);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 502);
        } catch (Throwable $exception) {
            Log::error('Gagal membuat tagihan pembayaran online.', [
                'order_number' => $order->order_number,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Gagal menghubungi layanan pembayaran online. Coba lagi, atau bayar tunai di toko.',
            ], 502);
        }
    }

    public function status(Order $order): JsonResponse
    {
        Gate::authorize('view', $order);

        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'payment_status' => $order->payment_status,
            'payment_status_label' => $order->paymentStatusLabel(),
            'is_paid' => $order->payment_status === Order::PAYMENT_PAID,
            'amount_paid' => (int) $order->amount_paid,
            'remaining_amount' => $order->remainingAmount(),
        ]);
    }

    public function downloadReceipt(Order $order, ReceiptService $receiptService): Response
    {
        Gate::authorize('downloadReceipt', $order);

        return $receiptService->downloadPdf($order);
    }
}
