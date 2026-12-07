<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class AdminSalesReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Product $printWarna;

    private Product $fotokopi;

    private Product $spanduk;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.admin_email_domain', 'tokoanda.com');

        $this->admin = User::factory()->admin()->create();
        $this->customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->printWarna = Product::factory()->create(['name' => 'Print Warna', 'unit_label' => 'lembar']);
        $this->fotokopi = Product::factory()->create(['name' => 'Fotokopi', 'unit_label' => 'lembar']);
        $this->spanduk = Product::factory()->meteran()->create(['name' => 'Spanduk Flexi']);

        // "Sekarang" = Kamis 10 Des 2026, 14.00 WIB
        $this->travelTo(Carbon::create(2026, 12, 10, 14, 0, 0, 'Asia/Jakarta'));

        // Hari ini (WIB): A dan C. C dibayar 00.30 WIB = 9 Des 17.30 UTC.
        $this->paidOrder('PS-A', '2026-12-10 09:00', [[$this->printWarna, 20, 2000], [$this->fotokopi, 30, 300]]);
        $this->paidOrder('PS-C', '2026-12-10 00:30', [[$this->printWarna, 3, 2000]]);
        // Kemarin 23.30 WIB = 9 Des 16.30 UTC, tidak boleh masuk "hari ini".
        $this->paidOrder('PS-B', '2026-12-09 23:30', [[$this->spanduk, 2, 50000, 1.25]]);
        // Bulan ini, di luar 7 hari terakhir.
        $this->paidOrder('PS-G', '2026-12-03 10:00', [[$this->printWarna, 10, 2000]]);
        // Bulan lalu.
        $this->paidOrder('PS-D', '2026-11-30 22:00', [[$this->printWarna, 35, 2000]]);

        // Belum lunas: tidak boleh dihitung di periode mana pun.
        $this->order('PS-E', Order::PAYMENT_UNPAID, null, '2026-12-10 10:00', [[$this->spanduk, 9, 111000, 2.0]]);
        $this->order('PS-F', Order::PAYMENT_EXPIRED, null, '2026-12-10 11:00', [[$this->spanduk, 2, 50000, 1.0]]);
        $this->order('PS-H', Order::PAYMENT_FAILED, null, '2026-12-05 11:00', [[$this->spanduk, 1, 70000, 1.0]]);
    }

    public function test_guest_and_customer_cannot_open_report_or_export(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
        $this->get(route('admin.reports.export'))->assertRedirect(route('login'));

        $this->actingAs($this->customer)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($this->customer)->get(route('admin.reports.export'))->assertForbidden();
    }

    public function test_this_month_report_counts_only_paid_orders_and_groups_by_wib_day_and_product(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports.index', ['periode' => 'bulan-ini']));

        $response->assertOk()
            ->assertViewHas('summary', [
                'orders_count' => 4,
                'revenue' => 175000,
                'average' => 43750,
            ])
            ->assertSee('Rp 175.000')
            ->assertDontSee('PS-E');

        $this->assertSame([
            ['date' => '2026-12-03', 'orders_count' => 1, 'revenue' => 20000],
            ['date' => '2026-12-09', 'orders_count' => 1, 'revenue' => 100000],
            ['date' => '2026-12-10', 'orders_count' => 2, 'revenue' => 55000],
        ], $this->dailyRows($response->viewData('daily')));

        $this->assertSame([
            ['name' => 'Spanduk Flexi', 'orders_count' => 1, 'units' => 2, 'area' => 2.5, 'revenue' => 100000],
            ['name' => 'Print Warna', 'orders_count' => 3, 'units' => 33, 'area' => null, 'revenue' => 66000],
            ['name' => 'Fotokopi', 'orders_count' => 1, 'units' => 30, 'area' => null, 'revenue' => 9000],
        ], $this->productRows($response->viewData('products')));
    }

    public function test_preset_periods_use_wib_day_boundaries(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.reports.index', ['periode' => 'hari-ini']))
            ->assertOk()
            ->assertViewHas('summary', ['orders_count' => 2, 'revenue' => 55000, 'average' => 27500]);

        $this->get(route('admin.reports.index', ['periode' => '7-hari']))
            ->assertOk()
            ->assertViewHas('summary', ['orders_count' => 3, 'revenue' => 155000, 'average' => 51667]);

        $this->get(route('admin.reports.index', ['periode' => 'rentang', 'dari' => '2026-11-30', 'sampai' => '2026-12-01']))
            ->assertOk()
            ->assertViewHas('summary', ['orders_count' => 1, 'revenue' => 70000, 'average' => 70000]);
    }

    public function test_report_defaults_to_this_month(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['orders_count'] === 4);
    }

    public function test_custom_range_is_validated(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('admin.reports.index', ['periode' => 'rentang', 'dari' => '2026-12-05', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors('sampai');

        $this->get(route('admin.reports.index', ['periode' => 'rentang', 'dari' => '2025-01-01', 'sampai' => '2026-12-01']))
            ->assertSessionHasErrors('sampai');

        $this->get(route('admin.reports.index', ['periode' => 'rentang']))
            ->assertSessionHasErrors(['dari', 'sampai']);

        $this->get(route('admin.reports.index', ['periode' => 'tahun-ini']))
            ->assertSessionHasErrors('periode');
    }

    public function test_invalid_range_error_is_shown_next_to_the_date_field(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.reports.index'))
            ->followingRedirects()
            ->get(route('admin.reports.index', ['periode' => 'rentang', 'dari' => '2026-12-05', 'sampai' => '2026-12-01']))
            ->assertOk()
            ->assertSee('<p id="sampai-error"', false)
            ->assertSee('Tanggal selesai tidak boleh sebelum tanggal mulai.')
            ->assertDontSee('Terjadi kesalahan validasi');
    }

    public function test_empty_period_shows_explanation_instead_of_zero_figures(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['periode' => 'rentang', 'dari' => '2026-10-01', 'sampai' => '2026-10-31']))
            ->assertOk()
            ->assertSee('Belum ada pesanan lunas pada periode ini.')
            ->assertSee('Pesanan lunas terakhir dibayar 10 Desember 2026.')
            ->assertDontSee('Rata-rata per pesanan')
            ->assertDontSee('Layanan terlaris')
            ->assertDontSee('Ekspor CSV');
    }

    public function test_store_without_any_paid_order_gets_first_run_explanation(): void
    {
        Order::query()->where('payment_status', Order::PAYMENT_PAID)->delete();

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Belum ada pesanan yang lunas.')
            ->assertSee('Laporan terisi sendiri begitu ada pembayaran lunas')
            ->assertDontSee('Belum ada pesanan lunas pada periode ini.');
    }

    public function test_csv_export_lists_paid_orders_in_selected_period(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.reports.export', ['periode' => '7-hari']));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertDownload('laporan-penjualan-2026-12-04-sd-2026-12-10.csv');

        $lines = array_values(array_filter(explode("\n", ltrim($response->streamedContent(), "\u{FEFF}"))));
        $rows = array_map(str_getcsv(...), $lines);

        $this->assertSame(
            ['Tanggal bayar (WIB)', 'No. pesanan', 'Pelanggan', 'Jumlah item', 'Metode bayar', 'Total (Rp)'],
            $rows[0],
        );
        $this->assertSame(['PS-B', 'PS-C', 'PS-A'], array_column(array_slice($rows, 1), 1));
        $this->assertSame('2026-12-09 23:30', $rows[1][0]);
        $this->assertSame(['100000', '6000', '49000'], array_column(array_slice($rows, 1), 5));
        $this->assertCount(4, $rows);
    }

    /**
     * @param  array<int, array{0: Product, 1: int, 2: int, 3?: float}>  $items
     */
    private function paidOrder(string $number, string $paidAtWib, array $items): Order
    {
        return $this->order($number, Order::PAYMENT_PAID, $paidAtWib, $paidAtWib, $items);
    }

    /**
     * @param  array<int, array{0: Product, 1: int, 2: int, 3?: float}>  $items  [produk, qty, harga per qty, luas per lembar untuk meteran]
     */
    private function order(string $number, string $paymentStatus, ?string $paidAtWib, string $createdAtWib, array $items): Order
    {
        $total = array_sum(array_map(fn (array $item): int => $item[1] * $item[2], $items));
        $createdAt = Carbon::parse($createdAtWib, 'Asia/Jakarta')->utc();

        $order = new Order([
            'user_id' => $this->customer->id,
            'order_number' => $number,
            'status' => $paymentStatus === Order::PAYMENT_PAID ? Order::STATUS_PROCESSING : Order::STATUS_WAITING_PAYMENT,
            'delivery_method' => Order::DELIVERY_PICKUP,
            'recipient_name' => 'Pelanggan '.$number,
            'recipient_phone' => '081200000000',
            'subtotal_amount' => $total,
            'total_amount' => $total,
            'payment_status' => $paymentStatus,
            'payment_type' => $paymentStatus === Order::PAYMENT_PAID ? 'QRIS' : null,
            'paid_at' => $paidAtWib ? Carbon::parse($paidAtWib, 'Asia/Jakarta')->utc() : null,
        ]);
        $order->timestamps = false;
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        foreach ($items as $item) {
            [$product, $qty, $unitPrice] = $item;
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'pricing_type' => $product->pricing_type,
                'unit_label' => $product->unit_label,
                'area' => $item[3] ?? null,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $qty * $unitPrice,
            ]);
        }

        return $order;
    }

    /**
     * @return array<int, array{date: string, orders_count: int, revenue: int}>
     */
    private function dailyRows(Collection $daily): array
    {
        return $daily->map(fn (array $day): array => [
            'date' => $day['date']->toDateString(),
            'orders_count' => $day['orders_count'],
            'revenue' => $day['revenue'],
        ])->values()->all();
    }

    /**
     * @return array<int, array{name: string, orders_count: int, units: int, area: float|null, revenue: int}>
     */
    private function productRows(Collection $products): array
    {
        return $products->map(fn (array $product): array => [
            'name' => $product['name'],
            'orders_count' => $product['orders_count'],
            'units' => $product['units'],
            'area' => $product['area'],
            'revenue' => $product['revenue'],
        ])->values()->all();
    }
}
