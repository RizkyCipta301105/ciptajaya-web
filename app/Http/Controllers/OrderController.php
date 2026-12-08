<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderFilterRequest;
use App\Http\Requests\UploadOrderDesignRequest;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(OrderFilterRequest $request): View
    {
        $filters = $request->validated();
        $activeStatus = $filters['status'] ?? '';

        $query = $request->user()
            ->orders()
            ->withCount('items')
            ->with('items.product:id,lead_time_days,requires_design_file');

        if ($activeStatus !== '') {
            $query->where('status', $activeStatus);
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('storefront.orders-index', [
            'orders' => $orders,
            'activeStatus' => $activeStatus,
            'statusLabels' => Order::statusLabels(),
        ]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['items.product:id,lead_time_days,requires_design_file', 'branch']);

        return view('storefront.orders-show', [
            'order' => $order,
        ]);
    }

    public function downloadDesign(Order $order, OrderItem $item): StreamedResponse
    {
        Gate::authorize('downloadFile', $order);

        if ($item->order_id !== $order->id || ! $item->design_file_path) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($item->design_file_path)) {
            abort(404);
        }

        $downloadName = $item->design_file_name ?: basename($item->design_file_path);

        return Storage::disk('local')->download($item->design_file_path, $downloadName);
    }

    public function uploadDesign(UploadOrderDesignRequest $request, Order $order, OrderItem $item): RedirectResponse
    {
        Gate::authorize('uploadFile', $order);

        if ($item->order_id !== $order->id) {
            abort(404);
        }

        $file = $request->file('design_file');
        $oldPath = $item->design_file_path;

        $storedPath = $file->store("design-files/orders/{$order->order_number}", 'local');
        $safeOriginal = Str::limit(basename($file->getClientOriginalName()), 200, '');

        $item->update([
            'design_file_path' => $storedPath,
            'design_file_name' => $safeOriginal,
            'design_file_mime' => $file->getClientMimeType(),
            'design_file_size' => (int) $file->getSize(),
        ]);

        if ($oldPath && $oldPath !== $storedPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        if (
            $order->status === Order::STATUS_WAITING_FILE
            && ! $order->items()->with('product:id,requires_design_file')->get()->contains(fn (OrderItem $orderItem): bool => $orderItem->isMissingDesignFile())
        ) {
            $nextStatus = match (true) {
                // Lunas online: langsung diproses seperti sebelumnya.
                $order->isPaid() && ! $order->isCashPayment() && ! $order->requiresDownPayment() => Order::STATUS_PROCESSING,
                // Sudah boleh dikerjakan (tunai, DP masuk, atau lunas): masuk antrean.
                $order->canEnterQueue() => Order::STATUS_QUEUED,
                default => Order::STATUS_WAITING_PAYMENT,
            };
            $order->update(['status' => $nextStatus]);
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', "File desain untuk {$item->product_name} berhasil diunggah.");
    }
}
