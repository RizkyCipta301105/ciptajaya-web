<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function placeOrder(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data): Order {
            $cart = $this->cartService->getDetailedCart($user);
            if ($cart['items'] === []) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang belanja Anda masih kosong.',
                ]);
            }

            // Toko tidak mengantar: semua pesanan diambil di toko.
            $branch = Branch::active()->findOrFail((int) $data['branch_id']);
            $branchSnapshot = "{$branch->name} ({$branch->address})";

            $paymentMethod = (string) $data['payment_method'];
            $downPayment = $this->requiresDownPayment($cart['items'])
                ? Order::downPaymentFor((int) $cart['subtotal'])
                : null;

            // Bayar tunai tanpa DP langsung masuk antrean; selain itu menunggu DP atau pelunasan.
            $queuedNow = $paymentMethod === Order::PAYMENT_METHOD_CASH && $downPayment === null;

            $orderNumber = $this->generateUniqueOrderNumber();
            $status = match (true) {
                $cart['has_missing_files'] => Order::STATUS_WAITING_FILE,
                $queuedNow => Order::STATUS_QUEUED,
                default => Order::STATUS_WAITING_PAYMENT,
            };

            $order = Order::create([
                'user_id' => $user->id,
                'order_number' => $orderNumber,
                'status' => $status,
                'delivery_method' => Order::DELIVERY_PICKUP,
                'branch_id' => $branch->id,
                'branch_snapshot' => $branchSnapshot,
                'recipient_name' => trim((string) $data['recipient_name']),
                'recipient_phone' => trim((string) $data['recipient_phone']),
                'shipping_address' => null,
                'customer_notes' => isset($data['customer_notes']) && trim((string) $data['customer_notes']) !== ''
                    ? trim((string) $data['customer_notes'])
                    : null,
                'subtotal_amount' => $cart['subtotal'],
                'shipping_cost' => 0,
                'total_amount' => $cart['subtotal'],
                'down_payment_amount' => $downPayment,
                'amount_paid' => 0,
                'payment_status' => Order::PAYMENT_UNPAID,
                'payment_method' => $paymentMethod,
                'queued_at' => $queuedNow ? now() : null,
            ]);

            foreach ($cart['items'] as $item) {
                $designPath = $this->moveDesignFileToOrder($item['design_file_path'], $orderNumber);

                $order->items()->create([
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'product_sku' => $item['product_sku'],
                    'pricing_type' => $item['pricing_type'],
                    'unit_label' => $item['unit_label'],
                    'variant_name' => $item['variant_name'],
                    'length' => $item['length'],
                    'width' => $item['width'],
                    'area' => $item['area'],
                    'finishing_snapshot' => $item['finishing_snapshot'],
                    'qty' => $item['qty'],
                    'notes' => $item['notes'],
                    'unit_price' => $item['unit_price'],
                    'finishing_total' => $item['finishing_total'],
                    'subtotal' => $item['subtotal'],
                    'design_file_path' => $designPath,
                    'design_file_name' => $item['design_file_name'],
                    'design_file_mime' => $item['design_file_mime'],
                    'design_file_size' => $item['design_file_size'],
                    'design_page_count' => $item['design_page_count'] ?? null,
                ]);
            }

            $this->cartService->clearCart($user, deleteFiles: false);

            return $order;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function requiresDownPayment(array $items): bool
    {
        $productIds = array_values(array_filter(array_map(fn (array $item) => $item['product_id'] ?? null, $items)));

        return $productIds !== [] && Product::query()->whereKey($productIds)->where('is_partner_made', true)->exists();
    }

    private function generateUniqueOrderNumber(): string
    {
        // Tanggal di nomor pesanan mengikuti WIB, sama dengan tanggal yang tampil ke pelanggan.
        $prefix = 'PS-'.now(Order::TIMEZONE)->format('Ymd').'-';

        do {
            $candidate = $prefix.Str::upper(Str::random(4));
        } while (Order::where('order_number', $candidate)->exists());

        return $candidate;
    }

    private function moveDesignFileToOrder(?string $cartPath, string $orderNumber): ?string
    {
        if (! $cartPath) {
            return null;
        }

        if (Storage::disk('local')->exists($cartPath) && str_starts_with($cartPath, 'design-files/cart/')) {
            $targetPath = "design-files/orders/{$orderNumber}/".basename($cartPath);
            Storage::disk('local')->move($cartPath, $targetPath);

            return $targetPath;
        }

        return $cartPath;
    }
}
