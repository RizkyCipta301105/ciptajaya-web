<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\WorkQueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrderEstimateTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Product $fotokopi;

    private Product $spanduk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->fotokopi = Product::factory()->create(['name' => 'Fotokopi', 'lead_time_days' => 0]);
        $this->spanduk = Product::factory()->meteran()->create(['name' => 'Spanduk Flexi', 'lead_time_days' => 3]);

        // "Sekarang" = Kamis 10 Des 2026, 14.00 WIB
        $this->travelTo(Carbon::create(2026, 12, 10, 14, 0, 0, 'Asia/Jakarta'));
    }

    public function test_estimate_is_payment_date_plus_longest_lead_time_in_wib(): void
    {
        // Bayar 8 Des 23.30 WIB (16.30 UTC): hitungan mulai dari tanggal WIB, bukan UTC.
        $order = $this->order('PS-CAMPUR', Order::STATUS_PROCESSING, '2026-12-08 23:30', [$this->fotokopi, $this->spanduk]);

        $this->assertSame(3, $order->leadTimeDays());
        $this->assertSame('2026-12-11', $order->estimatedCompletionDate()->toDateString());
        $this->assertFalse($order->isPastEstimate());
        $this->assertSame('Jumat, 11 Desember 2026', $order->estimatedCompletionLabel());
        $this->assertTrue($order->isPastEstimate(Carbon::create(2026, 12, 12, 0, 1, 0, 'Asia/Jakarta')));
    }

    public function test_unpaid_order_has_no_estimate_yet(): void
    {
        $order = $this->order('PS-BELUM', Order::STATUS_WAITING_PAYMENT, null, [$this->spanduk]);

        $this->assertNull($order->estimatedCompletionDate());
        $this->assertFalse($order->isPastEstimate());
        $this->assertSame('Dihitung setelah pembayaran', $order->estimatedCompletionLabel());
    }

    public function test_admin_queue_uses_the_same_estimate_as_the_order_model(): void
    {
        $order = $this->order('PS-CAMPUR', Order::STATUS_PROCESSING, '2026-12-06 09:00', [$this->fotokopi, $this->spanduk]);

        $entry = app(WorkQueueService::class)->entries()->first();

        $this->assertTrue($entry['due_date']->equalTo($order->estimatedCompletionDate()));
        $this->assertSame($order->isPastEstimate(), $entry['is_overdue']);
        $this->assertTrue($entry['is_overdue']);
    }

    public function test_order_list_shows_estimate_for_each_order(): void
    {
        $this->order('PS-LUNAS', Order::STATUS_PROCESSING, '2026-12-08 09:00', [$this->spanduk]);
        $this->order('PS-TUNGGU', Order::STATUS_PAID, '2026-12-10 09:00', [$this->fotokopi]);
        $this->order('PS-BELUM', Order::STATUS_WAITING_PAYMENT, null, [$this->spanduk]);
        $this->order('PS-SIAP', Order::STATUS_READY_OR_SHIPPED, '2026-12-07 09:00', [$this->fotokopi]);

        $this->actingAs($this->customer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Perkiraan Selesai')
            ->assertSee('Jumat, 11 Desember 2026')
            ->assertSee('Bisa ditunggu')
            ->assertSee('Dihitung setelah pembayaran')
            ->assertSee('Sudah siap diambil');
    }

    public function test_order_detail_explains_estimate_before_and_after_payment(): void
    {
        $unpaid = $this->order('PS-BELUM', Order::STATUS_WAITING_PAYMENT, null, [$this->spanduk]);
        $paid = $this->order('PS-LUNAS', Order::STATUS_PROCESSING, '2026-12-08 09:00', [$this->spanduk]);
        $late = $this->order('PS-TELAT', Order::STATUS_PROCESSING, '2026-12-05 09:00', [$this->spanduk]);

        $this->actingAs($this->customer);

        $this->get(route('orders.show', $unpaid))
            ->assertOk()
            ->assertSee('Dihitung setelah pembayaran')
            ->assertSee('Perkiraan dihitung dari tanggal bayar ditambah lama pengerjaan produk.');

        $this->get(route('orders.show', $paid))
            ->assertOk()
            ->assertSee('Jumat, 11 Desember 2026')
            ->assertSee('3 hari pengerjaan sejak pesanan masuk antrean, 8 Desember 2026.')
            ->assertDontSee('Pesanan belum siap sesuai perkiraan.');

        $this->get(route('orders.show', $late))
            ->assertOk()
            ->assertSee('Selasa, 8 Desember 2026')
            ->assertSee('Pesanan belum siap sesuai perkiraan.');
    }

    /**
     * @param  array<int, Product>  $products
     */
    private function order(string $number, string $status, ?string $paidAtWib, array $products): Order
    {
        $paidAt = $paidAtWib ? Carbon::parse($paidAtWib, 'Asia/Jakarta')->utc() : null;
        $createdAt = ($paidAt ?? now())->copy()->subHour();

        $order = new Order([
            'user_id' => $this->customer->id,
            'order_number' => $number,
            'status' => $status,
            'delivery_method' => Order::DELIVERY_PICKUP,
            'recipient_name' => 'Pelanggan '.$number,
            'recipient_phone' => '081200000000',
            'subtotal_amount' => 10000,
            'total_amount' => 10000,
            'payment_status' => $paidAt ? Order::PAYMENT_PAID : Order::PAYMENT_UNPAID,
            'paid_at' => $paidAt,
        ]);
        $order->timestamps = false;
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        foreach ($products as $product) {
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'pricing_type' => $product->pricing_type,
                'unit_label' => $product->unit_label,
                'qty' => 1,
                'unit_price' => 10000,
                'subtotal' => 10000,
                'design_file_path' => "design-files/orders/{$number}/file.pdf",
                'design_file_name' => 'file.pdf',
            ]);
        }

        return $order->fresh();
    }
}
