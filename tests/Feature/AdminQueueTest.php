<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class AdminQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Product $fotokopi;

    private Product $spanduk;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.admin_email_domain', 'tokoanda.com');

        $this->admin = User::factory()->admin()->create();
        $this->customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->fotokopi = Product::factory()->create(['name' => 'Fotokopi', 'unit_label' => 'lembar', 'lead_time_days' => 0]);
        $this->spanduk = Product::factory()->meteran()->create(['name' => 'Spanduk Flexi', 'lead_time_days' => 3]);

        // "Sekarang" = Kamis 10 Des 2026, 14.00 WIB
        $this->travelTo(Carbon::create(2026, 12, 10, 14, 0, 0, 'Asia/Jakarta'));
    }

    public function test_guest_and_customer_cannot_open_queue(): void
    {
        $this->get(route('admin.queue.index'))->assertRedirect(route('login'));
        $this->actingAs($this->customer)->get(route('admin.queue.index'))->assertForbidden();
    }

    public function test_queue_lists_paid_unfinished_orders_from_earliest_payment(): void
    {
        $this->order('PS-DIPROSES', Order::STATUS_PROCESSING, '2026-12-09 08:00', [$this->fotokopi]);
        $this->order('PS-DIBAYAR', Order::STATUS_PAID, '2026-12-08 10:00', [$this->fotokopi]);
        $this->order('PS-FILE', Order::STATUS_WAITING_FILE, '2026-12-09 07:59', [$this->fotokopi], withFile: false);

        // Tidak masuk antrean: belum lunas, sudah siap, selesai, batal.
        $this->order('PS-BELUM-BAYAR', Order::STATUS_WAITING_FILE, null, [$this->fotokopi], withFile: false);
        $this->order('PS-SIAP', Order::STATUS_READY_OR_SHIPPED, '2026-12-01 09:00', [$this->fotokopi]);
        $this->order('PS-SELESAI', Order::STATUS_COMPLETED, '2026-12-01 09:00', [$this->fotokopi]);
        $this->order('PS-BATAL', Order::STATUS_CANCELLED, '2026-12-01 09:00', [$this->fotokopi]);

        $response = $this->actingAs($this->admin)->get(route('admin.queue.index'));

        $response->assertOk()
            ->assertSeeInOrder(['PS-DIBAYAR', 'PS-FILE', 'PS-DIPROSES'])
            ->assertSee('Kurang 1 file')
            ->assertDontSee('PS-BELUM-BAYAR')
            ->assertDontSee('PS-SIAP')
            ->assertDontSee('PS-SELESAI')
            ->assertDontSee('PS-BATAL');

        $entries = $response->viewData('entries');
        $this->assertSame(['PS-DIBAYAR', 'PS-FILE', 'PS-DIPROSES'], $this->orderNumbers($entries));
        $this->assertSame([1, 2, 3], $entries->pluck('position')->all());
    }

    public function test_estimate_uses_longest_lead_time_and_flags_overdue_orders(): void
    {
        // Spanduk 3 hari + fotokopi 0 hari, bayar 8 Des: target 11 Des, belum lewat.
        $this->order('PS-CAMPUR', Order::STATUS_PROCESSING, '2026-12-08 09:00', [$this->fotokopi, $this->spanduk]);
        // Spanduk bayar 6 Des: target 9 Des, sudah lewat.
        $this->order('PS-TELAT', Order::STATUS_PROCESSING, '2026-12-06 09:00', [$this->spanduk]);
        // Fotokopi bayar hari ini: bisa ditunggu, target hari ini.
        $this->order('PS-TUNGGU', Order::STATUS_PAID, '2026-12-10 09:00', [$this->fotokopi]);
        // Fotokopi bayar kemarin 23.30 WIB: target kemarin, sudah lewat.
        $this->order('PS-KEMARIN', Order::STATUS_PAID, '2026-12-09 23:30', [$this->fotokopi]);

        $response = $this->actingAs($this->admin)->get(route('admin.queue.index'));

        $estimates = $response->viewData('entries')->mapWithKeys(fn (array $entry): array => [
            $entry['order']->order_number => [
                'lead_days' => $entry['lead_days'],
                'due_date' => $entry['due_date']->toDateString(),
                'is_overdue' => $entry['is_overdue'],
            ],
        ])->all();

        $this->assertSame([
            'PS-TELAT' => ['lead_days' => 3, 'due_date' => '2026-12-09', 'is_overdue' => true],
            'PS-CAMPUR' => ['lead_days' => 3, 'due_date' => '2026-12-11', 'is_overdue' => false],
            'PS-KEMARIN' => ['lead_days' => 0, 'due_date' => '2026-12-09', 'is_overdue' => true],
            'PS-TUNGGU' => ['lead_days' => 0, 'due_date' => '2026-12-10', 'is_overdue' => false],
        ], $estimates);

        $response->assertViewHas('overdueCount', 2)
            ->assertSee('Bisa ditunggu')
            ->assertSee('Lewat estimasi')
            ->assertSee('Jumat, 11 Des');
    }

    public function test_order_is_not_overdue_until_its_due_day_ends(): void
    {
        $this->order('PS-TUNGGU', Order::STATUS_PAID, '2026-12-10 09:00', [$this->fotokopi]);

        $this->travelTo(Carbon::create(2026, 12, 10, 23, 59, 0, 'Asia/Jakarta'));
        $this->actingAs($this->admin)->get(route('admin.queue.index'))->assertViewHas('overdueCount', 0);

        $this->travelTo(Carbon::create(2026, 12, 11, 0, 1, 0, 'Asia/Jakarta'));
        $this->actingAs($this->admin)->get(route('admin.queue.index'))->assertViewHas('overdueCount', 1);
    }

    public function test_quick_actions_update_status_and_return_to_queue(): void
    {
        $order = $this->order('PS-A', Order::STATUS_PAID, '2026-12-10 09:00', [$this->fotokopi]);
        $this->actingAs($this->admin);

        // File belum dicek: antrean menyuruh cek file dulu.
        $this->get(route('admin.queue.index'))->assertSee('Cek file dulu')->assertSee('Belum dicek');
        $order->items()->update(['file_review_status' => OrderItem::FILE_APPROVED]);

        $this->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_PROCESSING, 'kembali' => 'antrean'])
            ->assertRedirect(route('admin.queue.index'));
        $this->assertSame(Order::STATUS_PROCESSING, $order->refresh()->status);

        $this->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_READY_OR_SHIPPED, 'kembali' => 'antrean'])
            ->assertRedirect(route('admin.queue.index'));
        $this->assertSame(Order::STATUS_READY_OR_SHIPPED, $order->refresh()->status);

        $this->get(route('admin.queue.index'))
            ->assertOk()
            ->assertSee('Status pesanan PS-A diperbarui menjadi Siap Diambil/Dikirim.')
            ->assertSee('Antrean kosong.')
            ->assertViewHas('entries', fn (Collection $entries): bool => $entries->isEmpty());

        $this->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_COMPLETED, 'kembali' => 'ke-mana-saja'])
            ->assertSessionHasErrors('kembali');
    }

    public function test_sidebar_shows_queue_above_orders(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.queue.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'href="'.route('admin.queue.index').'"',
                'href="'.route('admin.orders.index').'"',
                'href="'.route('admin.reports.index').'"',
            ], false);
    }

    /**
     * @param  array<int, Product>  $products
     */
    private function order(string $number, string $status, ?string $paidAtWib, array $products, bool $withFile = true): Order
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
                'length' => $product->pricing_type === Product::PRICING_METERAN ? 2.0 : null,
                'width' => $product->pricing_type === Product::PRICING_METERAN ? 1.0 : null,
                'area' => $product->pricing_type === Product::PRICING_METERAN ? 2.0 : null,
                'qty' => 1,
                'unit_price' => 10000,
                'subtotal' => 10000,
                'design_file_path' => $withFile ? "design-files/orders/{$number}/file.pdf" : null,
                'design_file_name' => $withFile ? 'file.pdf' : null,
            ]);
        }

        return $order;
    }

    /**
     * @return array<int, string>
     */
    private function orderNumbers(Collection $entries): array
    {
        return $entries->map(fn (array $entry): string => $entry['order']->order_number)->values()->all();
    }
}
