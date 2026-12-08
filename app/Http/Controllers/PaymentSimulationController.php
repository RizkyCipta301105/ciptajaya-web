<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymentGateway;
use App\Services\SimulatedPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/**
 * Halaman bayar tiruan untuk demo. Tidak ada (404) kalau mode simulasi tidak aktif.
 */
class PaymentSimulationController extends Controller
{
    public function show(Order $order): View|RedirectResponse
    {
        abort_unless(PaymentGateway::isSimulation(), 404);
        Gate::authorize('pay', $order);

        if ((int) $order->payment_due_amount <= 0 || blank($order->payment_url)) {
            return redirect()
                ->route('orders.show', $order)
                ->with('error', 'Tagihan simulasi ini sudah selesai. Tekan tombol bayar online lagi untuk membuat tagihan baru.');
        }

        return view('storefront.payment-simulation', [
            'order' => $order,
            'amount' => (int) $order->payment_due_amount,
            'isDownPayment' => ! $order->isDownPaymentSettled(),
        ]);
    }

    public function complete(Request $request, Order $order, SimulatedPaymentService $simulation): RedirectResponse
    {
        abort_unless(PaymentGateway::isSimulation(), 404);
        Gate::authorize('pay', $order);

        $result = (string) $request->validate([
            'hasil' => ['required', Rule::in([
                SimulatedPaymentService::RESULT_PAID,
                SimulatedPaymentService::RESULT_FAILED,
                SimulatedPaymentService::RESULT_EXPIRED,
            ])],
        ])['hasil'];

        try {
            $simulation->complete($order, $result);
        } catch (RuntimeException $exception) {
            return redirect()->route('orders.show', $order)->with('error', $exception->getMessage());
        }

        $message = match ($result) {
            SimulatedPaymentService::RESULT_PAID => 'Simulasi pembayaran berhasil dicatat.',
            SimulatedPaymentService::RESULT_FAILED => 'Simulasi pembayaran gagal. Belum ada uang yang tercatat.',
            default => 'Simulasi tagihan kedaluwarsa. Belum ada uang yang tercatat.',
        };

        return redirect()
            ->route('orders.show', $order)
            ->with($result === SimulatedPaymentService::RESULT_PAID ? 'success' : 'error', $message);
    }
}
