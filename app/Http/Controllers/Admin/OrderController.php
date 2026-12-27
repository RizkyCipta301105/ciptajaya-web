<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminOrderFilterRequest;
use App\Http\Requests\Admin\ReceiveCashPaymentRequest;
use App\Http\Requests\Admin\ReviewDesignFileRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Services\OrderPaymentService;
use App\Services\ReceiptService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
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
        $waMessage = rawurlencode($this->buildWhatsAppMessage($order));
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
        $previousStatus = $order->status;
        $newStatus = (string) $request->validated()['status'];
        $order->update(['status' => $newStatus]);

        AuditLogger::record('order.status_updated', [
            'order_number' => $order->order_number,
            'from_status' => $previousStatus,
            'to_status' => $newStatus,
            'actor_id' => $request->user()?->id,
        ]);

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
        if ($item->order_id !== $order->id) {
            abort(404);
        }

        $item->loadMissing('product:id,requires_design_file');
        $decision = $request->validated('keputusan');

        if ($decision === ReviewDesignFileRequest::APPROVE_WHATSAPP) {
            if (! $item->needsDesignFile() || $item->hasDesignFile()) {
                abort(404);
            }

            $item->update([
                'file_review_status' => OrderItem::FILE_APPROVED_WHATSAPP,
                'file_review_note' => null,
                'file_reviewed_at' => now(),
                'file_reviewed_by' => $request->user()->id,
            ]);

            AuditLogger::record('order.file_reviewed', [
                'order_number' => $order->order_number,
                'order_item_id' => $item->id,
                'decision' => $decision,
                'file_review_status' => OrderItem::FILE_APPROVED_WHATSAPP,
                'actor_id' => $request->user()?->id,
            ]);

            $order->advanceFromWaitingFileIfReady();

            return redirect()
                ->route('admin.orders.show', $order)
                ->with('success', "File {$item->product_name} ditandai sudah diterima via WhatsApp dan siap cetak.");
        }

        if (! $item->hasDesignFile()) {
            abort(404);
        }

        $approved = $decision === ReviewDesignFileRequest::APPROVE;

        $reviewStatus = $approved ? OrderItem::FILE_APPROVED : OrderItem::FILE_REVISION;

        $item->update([
            'file_review_status' => $reviewStatus,
            'file_review_note' => $approved ? null : $request->validated('catatan'),
            'file_reviewed_at' => now(),
            'file_reviewed_by' => $request->user()->id,
        ]);

        AuditLogger::record('order.file_reviewed', [
            'order_number' => $order->order_number,
            'order_item_id' => $item->id,
            'decision' => $decision,
            'file_review_status' => $reviewStatus,
            'actor_id' => $request->user()?->id,
        ]);

        $message = $approved
            ? "File {$item->product_name} ditandai siap cetak."
            : "Revisi file {$item->product_name} dicatat. Pelanggan melihat catatannya di halaman pesanan; kabari juga lewat WhatsApp.";

        return redirect()->route('admin.orders.show', $order)->with('success', $message);
    }

    public function previewDesign(Order $order, OrderItem $item): StreamedResponse
    {
        if ($item->order_id !== $order->id || ! $item->design_file_path) {
            abort(404);
        }

        $mime = $item->previewMimeType();
        if ($mime === null || ! Storage::disk('local')->exists($item->design_file_path)) {
            abort(404);
        }

        $fileName = $item->design_file_name ?: basename($item->design_file_path);

        return Storage::disk('local')->response(
            $item->design_file_path,
            $fileName,
            [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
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

    public function downloadReceipt(Request $request, Order $order, ReceiptService $receiptService): Response
    {
        if ($order->status === Order::STATUS_CANCELLED) {
            abort(404);
        }

        return $request->boolean('inline')
            ? $receiptService->streamPdf($order)
            : $receiptService->downloadPdf($order);
    }

    private function buildWhatsAppMessage(Order $order): string
    {
        $siteName = Setting::getValue('site_name', 'Cipta Jaya Printing');
        $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
        $greeting = "Halo {$order->recipient_name}, kami dari {$siteName} terkait pesanan {$order->order_number}.";

        $revisionItems = $order->items->filter(fn (OrderItem $item): bool => $item->needsFileRevision());
        if ($revisionItems->isNotEmpty()) {
            $notes = $revisionItems
                ->map(fn (OrderItem $item): string => $item->product_name.($item->file_review_note ? " ({$item->file_review_note})" : ''))
                ->join('; ');

            return "{$greeting} Ada file desain yang perlu direvisi sebelum dicetak: {$notes}. Mohon kirim ulang file perbaikannya lewat halaman pesanan atau chat ini ya.";
        }

        return match ($order->status) {
            Order::STATUS_WAITING_FILE => "{$greeting} File desain untuk pesanan ini belum kami terima. Silakan unggah di halaman pesanan atau kirim lewat WhatsApp ini agar bisa segera kami kerjakan.",
            Order::STATUS_WAITING_PAYMENT => $order->requiresDownPayment() && ! $order->isDownPaymentSettled()
                ? "{$greeting} Pesanan membutuhkan DP {$rupiah($order->nextPaymentAmount())} sebelum bisa masuk antrean pengerjaan. Silakan selesaikan pembayaran di halaman pesanan atau datang ke toko."
                : "{$greeting} Menunggu pembayaran sebesar {$rupiah($order->remainingAmount())}. Silakan selesaikan pembayaran agar pesanan bisa segera kami kerjakan.",
            Order::STATUS_READY_OR_SHIPPED => $order->remainingAmount() > 0
                ? "{$greeting} Pesanan kamu sudah siap diambil di toko. Sisa pembayaran saat ambil: {$rupiah($order->remainingAmount())}. Terima kasih."
                : "{$greeting} Pesanan kamu sudah siap diambil di toko. Pembayaran sudah lunas. Terima kasih.",
            Order::STATUS_PROCESSING => "{$greeting} Pesanan kamu saat ini sedang kami kerjakan. Kami kabari lagi begitu sudah siap diambil.",
            default => "Halo {$order->recipient_name}, kami dari {$siteName} ingin mengonfirmasi pesanan {$order->order_number} (Status: {$order->statusLabel()}).",
        };
    }
}
