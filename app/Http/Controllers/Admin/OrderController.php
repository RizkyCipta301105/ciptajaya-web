<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminOrderFilterRequest;
use App\Http\Requests\Admin\ReceiveCashPaymentRequest;
use App\Http\Requests\Admin\ReviewDesignFileRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderPaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(AdminOrderFilterRequest $request): View
    {
        $filters = $request->validated();
        $activeStatus = $filters['status'] ?? '';
        $activePaymentStatus = $filters['payment_status'] ?? '';
        $search = trim((string) ($filters['q'] ?? ''));

        $query = Order::with('user')->withCount('items');

        if ($activeStatus !== '') {
            $query->where('status', $activeStatus);
        }

        if ($activePaymentStatus !== '') {
            $query->where('payment_status', $activePaymentStatus);
        }

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function (Builder $builder) use ($like): void {
                $builder
                    ->where('order_number', 'like', $like)
                    ->orWhere('recipient_name', 'like', $like)
                    ->orWhere('recipient_phone', 'like', $like)
                    ->orWhereHas('user', fn (Builder $u) => $u->where('email', 'like', $like));
            });
        }

        $orders = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'activeStatus' => $activeStatus,
            'activePaymentStatus' => $activePaymentStatus,
            'search' => $search,
            'statusLabels' => Order::statusLabels(),
            'paymentStatusLabels' => Order::paymentStatusLabels(),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'branch', 'items.product:id,lead_time_days,requires_design_file,counts_pdf_pages', 'payments.receiver']);

        $digits = preg_replace('/\D+/', '', (string) $order->recipient_phone);
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }
        $waMessage = rawurlencode("Halo {$order->recipient_name}, kami dari Cipta Jaya Printing ingin mengonfirmasi pesanan {$order->order_number} (Status: {$order->statusLabel()}).");
        $whatsappUrl = $digits !== '' ? "https://wa.me/{$digits}?text={$waMessage}" : null;

        return view('admin.orders.show', [
            'order' => $order,
            'statusLabels' => Order::statusLabels(),
            'whatsappUrl' => $whatsappUrl,
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        // Ubah status hanya mengubah tahap kerja. Uang masuk dicatat lewat Xendit atau tombol terima tunai.
        $order->update(['status' => (string) $request->validated()['status']]);

        $backTo = $request->validated('kembali') === 'antrean'
            ? route('admin.queue.index')
            : route('admin.orders.show', $order);

        return redirect($backTo)
            ->with('success', "Status pesanan {$order->order_number} diperbarui menjadi {$order->statusLabel()}.");
    }

    public function receiveCash(ReceiveCashPaymentRequest $request, Order $order, OrderPaymentService $payments): RedirectResponse
    {
        $amount = DB::transaction(function () use ($request, $order, $payments): int {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $amount = $request->amount($locked);

            $payments->record($locked, $amount, OrderPaymentService::METHOD_CASH, receivedBy: $request->user());

            return $amount;
        });

        $order->refresh();
        $label = $order->isPaid() ? 'Pesanan lunas' : 'DP tercatat, sisa Rp '.number_format($order->remainingAmount(), 0, ',', '.');

        return redirect()
            ->back(fallback: route('admin.orders.show', $order))
            ->with('success', 'Pembayaran tunai Rp '.number_format($amount, 0, ',', '.')." untuk {$order->order_number} diterima. {$label}.");
    }

    public function reviewFile(ReviewDesignFileRequest $request, Order $order, OrderItem $item): RedirectResponse
    {
        if ($item->order_id !== $order->id || ! $item->hasDesignFile()) {
            abort(404);
        }

        $approved = $request->validated('keputusan') === ReviewDesignFileRequest::APPROVE;

        $item->update([
            'file_review_status' => $approved ? OrderItem::FILE_APPROVED : OrderItem::FILE_REVISION,
            'file_review_note' => $approved ? null : $request->validated('catatan'),
            'file_reviewed_at' => now(),
            'file_reviewed_by' => $request->user()->id,
        ]);

        $message = $approved
            ? "File {$item->product_name} ditandai siap cetak."
            : "Revisi file {$item->product_name} dicatat. Pelanggan melihat catatannya di halaman pesanan; kabari juga lewat WhatsApp.";

        return redirect()->route('admin.orders.show', $order)->with('success', $message);
    }

    public function downloadDesign(Order $order, OrderItem $item): StreamedResponse
    {
        if ($item->order_id !== $order->id || ! $item->design_file_path) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($item->design_file_path)) {
            abort(404);
        }

        $downloadName = $item->design_file_name ?: basename($item->design_file_path);

        return Storage::disk('local')->download($item->design_file_path, $downloadName);
    }
}
