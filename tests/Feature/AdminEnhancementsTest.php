<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Tests\TestCase;

class AdminEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Product $printWarna;

    private Product $spanduk;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.admin_email_domain', 'tokoanda.com');
        config()->set('auth.admin_email', 'owner@tokoanda.com');
        config()->set('auth.admin_password', 'temporary-test-pass');

        $this->seed(DatabaseSeeder::class);
        Cache::flush();

        $this->admin = User::where('email', 'owner@tokoanda.com')->firstOrFail();
        $this->admin->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->printWarna = Product::where('slug', 'print-warna')->firstOrFail();
        $this->spanduk = Product::where('slug', 'spanduk-flexi-china-280gr')->firstOrFail();

        $this->travelTo(Carbon::create(2026, 12, 10, 14, 0, 0, 'Asia/Jakarta'));
    }

    public function test_dashboard_and_sidebar_display_operational_metrics_badges_and_all_eight_statuses(): void
    {
        // Order lewat estimasi (spanduk 3 hari, masuk antrean 5 Des) dan file belum dicek.
        $overdueOrder = $this->createOrder('PS-OVERDUE', [
            'status' => Order::STATUS_QUEUED,
            'payment_status' => Order::PAYMENT_PARTIAL,
            'total_amount' => 100000,
            'amount_paid' => 50000,
            'queued_at' => Carbon::create(2026, 12, 5, 9, 0, 0, 'Asia/Jakarta')->utc(),
        ], $this->spanduk, withFile: true);

        // Order siap diambil tapi belum lunas.
        $readyUnpaid = $this->createOrder('PS-READY-UNPAID', [
            'status' => Order::STATUS_READY_OR_SHIPPED,
            'payment_status' => Order::PAYMENT_UNPAID,
            'payment_method' => Order::PAYMENT_METHOD_CASH,
            'total_amount' => 45000,
            'amount_paid' => 0,
            'queued_at' => Carbon::create(2026, 12, 10, 8, 0, 0, 'Asia/Jakarta')->utc(),
        ], $this->printWarna, withFile: true, reviewStatus: OrderItem::FILE_APPROVED);

        // Order lunas hari ini + pengeluaran bulan ini -> laba kotor.
        $this->createOrder('PS-PAID-TODAY', [
            'status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_PAID,
            'total_amount' => 200000,
            'amount_paid' => 200000,
            'paid_at' => Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Jakarta')->utc(),
        ], $this->printWarna, withFile: true, reviewStatus: OrderItem::FILE_APPROVED);

        Expense::factory()->create([
            'spent_on' => '2026-12-08',
            'category' => Expense::CATEGORY_MATERIAL,
            'amount' => 75000,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('queueTotal', 1)
            ->assertViewHas('overdueCount', 1)
            ->assertViewHas('monthExpenses', 75000)
            ->assertViewHas('monthGrossProfit', 125000)
            ->assertSee('Rp 200.000')
            ->assertSee('Rp 75.000')
            ->assertSee('Rp 125.000')
            ->assertSee('Lewat estimasi')
            ->assertSee($overdueOrder->order_number)
            ->assertSee($readyUnpaid->order_number)
            ->assertSee('Rp 45.000')
            ->assertSeeInOrder(['1', 'pesanan di antrean (1 lewat estimasi)'])
            ->assertSeeInOrder(['1', 'pesanan dengan file belum dicek']);

        foreach (Order::statusLabels() as $label) {
            $response->assertSee($label);
        }
    }

    public function test_branch_edit_preserves_and_updates_google_maps_url(): void
    {
        $branch = Branch::firstOrFail();
        $originalUrl = 'https://www.google.com/maps/search/?api=1&query=CIPTA+JAYA+PRINTING';
        $branch->update(['google_maps_url' => $originalUrl]);

        $this->actingAs($this->admin)
            ->get(route('admin.branches.edit', $branch))
            ->assertOk()
            ->assertSee('name="google_maps_url"', false)
            ->assertSee($originalUrl);

        // Update tanpa mengirim google_maps_url tidak menghapus URL lama.
        $this->actingAs($this->admin)
            ->put(route('admin.branches.update', $branch), [
                'name' => $branch->name,
                'city' => $branch->city,
                'address' => $branch->address,
                'phone' => $branch->phone,
                'whatsapp' => $branch->whatsapp,
                'operational_hours' => $branch->operational_hours,
                'sort_order' => $branch->sort_order,
                'is_main' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.branches.index'));

        $this->assertSame($originalUrl, $branch->fresh()->google_maps_url);

        // Mengubah URL lewat form berhasil tersimpan.
        $updatedUrl = 'https://maps.google.com/?q=Cipta+Jaya+Baru';
        $this->actingAs($this->admin)
            ->put(route('admin.branches.update', $branch), [
                'name' => $branch->name,
                'city' => $branch->city,
                'address' => $branch->address,
                'phone' => $branch->phone,
                'whatsapp' => $branch->whatsapp,
                'google_maps_url' => $updatedUrl,
                'operational_hours' => $branch->operational_hours,
                'sort_order' => $branch->sort_order,
                'is_main' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.branches.index'));

        $this->assertSame($updatedUrl, $branch->fresh()->google_maps_url);

        // Mengosongkan field google_maps_url secara sengaja mengosongkan di DB.
        $this->actingAs($this->admin)
            ->put(route('admin.branches.update', $branch), [
                'name' => $branch->name,
                'city' => $branch->city,
                'address' => $branch->address,
                'phone' => $branch->phone,
                'whatsapp' => $branch->whatsapp,
                'google_maps_url' => '',
                'operational_hours' => $branch->operational_hours,
                'sort_order' => $branch->sort_order,
                'is_main' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.branches.index'));

        $this->assertNull($branch->fresh()->google_maps_url);
    }

    public function test_admin_can_preview_pdf_and_image_design_files_inline_safely(): void
    {
        Storage::fake('local');

        $pdfOrder = $this->createOrder('PS-PREV-PDF', [], $this->printWarna, withFile: false);
        $pdfPath = 'design-files/orders/PS-PREV-PDF/dokumen.pdf';
        Storage::disk('local')->put($pdfPath, '%PDF-1.4 sample');
        $pdfItem = $pdfOrder->items()->firstOrFail();
        $pdfItem->update([
            'design_file_path' => $pdfPath,
            'design_file_name' => 'dokumen.pdf',
            'design_file_mime' => 'application/pdf',
        ]);

        $imgPath = 'design-files/orders/PS-PREV-PDF/desain.png';
        Storage::disk('local')->put($imgPath, 'png-binary-placeholder');
        $imgItem = $pdfOrder->items()->create([
            'product_id' => $this->spanduk->id,
            'product_name' => $this->spanduk->name,
            'product_sku' => $this->spanduk->sku,
            'pricing_type' => $this->spanduk->pricing_type,
            'unit_label' => $this->spanduk->unit_label,
            'qty' => 1,
            'unit_price' => 18000,
            'subtotal' => 18000,
            'design_file_path' => $imgPath,
            'design_file_name' => 'desain.png',
            'design_file_mime' => 'image/png',
        ]);

        $zipPath = 'design-files/orders/PS-PREV-PDF/arsip.zip';
        Storage::disk('local')->put($zipPath, 'PK-zip-placeholder');
        $zipItem = $pdfOrder->items()->create([
            'product_id' => $this->spanduk->id,
            'product_name' => $this->spanduk->name,
            'product_sku' => $this->spanduk->sku,
            'pricing_type' => $this->spanduk->pricing_type,
            'unit_label' => $this->spanduk->unit_label,
            'qty' => 1,
            'unit_price' => 18000,
            'subtotal' => 18000,
            'design_file_path' => $zipPath,
            'design_file_name' => 'arsip.zip',
            'design_file_mime' => 'application/zip',
        ]);

        $otherOrder = $this->createOrder('PS-PREV-OTHER', [], $this->printWarna, withFile: true);

        // Non-admin ditolak.
        $this->actingAs($this->customer)
            ->get(route('admin.orders.items.preview', [$pdfOrder, $pdfItem]))
            ->assertForbidden();

        // Admin bisa pratinjau PDF inline dengan nosniff.
        $pdfRes = $this->actingAs($this->admin)
            ->get(route('admin.orders.items.preview', [$pdfOrder, $pdfItem]));
        $pdfRes->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', (string) $pdfRes->headers->get('Content-Disposition'));

        // Admin bisa pratinjau PNG inline dengan nosniff.
        $imgRes = $this->actingAs($this->admin)
            ->get(route('admin.orders.items.preview', [$pdfOrder, $imgItem]));
        $imgRes->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', (string) $imgRes->headers->get('Content-Disposition'));

        // ZIP tidak boleh dipratinjau inline.
        $this->actingAs($this->admin)
            ->get(route('admin.orders.items.preview', [$pdfOrder, $zipItem]))
            ->assertNotFound();

        // Item milik order lain menghasilkan 404.
        $this->actingAs($this->admin)
            ->get(route('admin.orders.items.preview', [$otherOrder, $pdfItem]))
            ->assertNotFound();

        // Halaman detail menampilkan tombol Pratinjau file.
        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $pdfOrder))
            ->assertOk()
            ->assertSee('Pratinjau file');
    }

    public function test_admin_can_stream_and_download_receipt_pdf_for_unpaid_partial_and_paid_orders(): void
    {
        $unpaid = $this->createOrder('PS-NOTA-UNPAID', [
            'status' => Order::STATUS_QUEUED,
            'payment_status' => Order::PAYMENT_UNPAID,
            'total_amount' => 30000,
            'amount_paid' => 0,
        ], $this->printWarna, withFile: false);

        $partial = $this->createOrder('PS-NOTA-DP', [
            'status' => Order::STATUS_QUEUED,
            'payment_status' => Order::PAYMENT_PARTIAL,
            'total_amount' => 100000,
            'down_payment_amount' => 50000,
            'amount_paid' => 50000,
        ], $this->spanduk, withFile: false);

        $paid = $this->createOrder('PS-NOTA-PAID', [
            'status' => Order::STATUS_COMPLETED,
            'payment_status' => Order::PAYMENT_PAID,
            'total_amount' => 25000,
            'amount_paid' => 25000,
            'paid_at' => now(),
        ], $this->printWarna, withFile: false);

        $cancelled = $this->createOrder('PS-NOTA-BATAL', [
            'status' => Order::STATUS_CANCELLED,
            'payment_status' => Order::PAYMENT_UNPAID,
        ], $this->printWarna, withFile: false);

        // Non-admin ditolak di route admin; route pelanggan tetap 403 kalau belum lunas.
        $this->actingAs($this->customer)->get(route('admin.orders.receipt', $unpaid))->assertForbidden();
        $this->actingAs($this->customer)->get(route('orders.receipt', $unpaid))->assertForbidden();

        // Admin download PDF untuk belum lunas, DP sebagian, dan lunas.
        foreach ([$unpaid, $partial, $paid] as $order) {
            $download = $this->actingAs($this->admin)->get(route('admin.orders.receipt', $order));
            $download->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $download->headers->get('content-type'));
            $this->assertStringContainsString('attachment', (string) $download->headers->get('content-disposition'));
            $this->assertStringStartsWith('%PDF', $download->getContent());
        }

        // Mode inline untuk cetak nota langsung di tab baru.
        $inline = $this->actingAs($this->admin)->get(route('admin.orders.receipt', ['order' => $partial, 'inline' => 1]));
        $inline->assertOk();
        $this->assertStringContainsString('inline', (string) $inline->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $inline->getContent());

        // Pesanan dibatalkan tidak menyediakan nota.
        $this->actingAs($this->admin)->get(route('admin.orders.receipt', $cancelled))->assertNotFound();
    }

    public function test_admin_expenses_can_be_filtered_and_show_filtered_empty_state(): void
    {
        Expense::factory()->create([
            'spent_on' => '2026-12-05',
            'category' => Expense::CATEGORY_MATERIAL,
            'amount' => 120000,
            'notes' => 'Kertas HVS A4 4 rim',
        ]);
        Expense::factory()->create([
            'spent_on' => '2026-12-06',
            'category' => Expense::CATEGORY_ELECTRICITY,
            'amount' => 300000,
            'notes' => 'Token listrik toko',
        ]);
        Expense::factory()->create([
            'spent_on' => '2026-11-12',
            'category' => Expense::CATEGORY_MATERIAL,
            'amount' => 90000,
            'notes' => 'Kertas HVS F4 bulan lalu',
        ]);

        // Filter kategori + bulan.
        $this->actingAs($this->admin)
            ->get(route('admin.expenses.index', [
                'kategori' => Expense::CATEGORY_MATERIAL,
                'bulan' => '2026-12',
            ]))
            ->assertOk()
            ->assertViewHas('filteredTotal', 120000)
            ->assertSee('Kertas HVS A4 4 rim')
            ->assertDontSee('Token listrik toko')
            ->assertDontSee('Kertas HVS F4 bulan lalu')
            ->assertSee('Reset');

        // Filter pencarian catatan.
        $this->actingAs($this->admin)
            ->get(route('admin.expenses.index', ['q' => 'Token']))
            ->assertOk()
            ->assertViewHas('filteredTotal', 300000)
            ->assertSee('Token listrik toko')
            ->assertDontSee('Kertas HVS A4 4 rim');

        // Filter tanpa hasil menampilkan empty state filter (bukan empty state awal).
        $this->actingAs($this->admin)
            ->get(route('admin.expenses.index', ['q' => 'tidak-ada-kata-ini']))
            ->assertOk()
            ->assertSee('Tidak ada pengeluaran yang cocok dengan filter ini.')
            ->assertSee('Reset filter')
            ->assertDontSee('Belum ada pengeluaran yang dicatat.');
    }

    public function test_whatsapp_link_message_adapts_to_order_status_and_file_revision(): void
    {
        $readyUnpaid = $this->createOrder('PS-WA-UNPAID', [
            'status' => Order::STATUS_READY_OR_SHIPPED,
            'payment_status' => Order::PAYMENT_UNPAID,
            'total_amount' => 35000,
            'amount_paid' => 0,
        ], $this->printWarna, withFile: true, reviewStatus: OrderItem::FILE_APPROVED);

        $readyPaid = $this->createOrder('PS-WA-PAID', [
            'status' => Order::STATUS_READY_OR_SHIPPED,
            'payment_status' => Order::PAYMENT_PAID,
            'total_amount' => 35000,
            'amount_paid' => 35000,
            'paid_at' => now(),
        ], $this->printWarna, withFile: true, reviewStatus: OrderItem::FILE_APPROVED);

        $waitingFile = $this->createOrder('PS-WA-FILE', [
            'status' => Order::STATUS_WAITING_FILE,
            'payment_status' => Order::PAYMENT_UNPAID,
        ], $this->printWarna, withFile: false);

        $revision = $this->createOrder('PS-WA-REV', [
            'status' => Order::STATUS_QUEUED,
            'payment_status' => Order::PAYMENT_UNPAID,
        ], $this->printWarna, withFile: true, reviewStatus: OrderItem::FILE_REVISION);
        $revision->items()->update(['file_review_note' => 'Resolusi pecah']);

        $this->actingAs($this->admin)->get(route('admin.orders.show', $readyUnpaid))
            ->assertOk()
            ->assertSee(rawurlencode('siap diambil di toko. Sisa pembayaran saat ambil: Rp 35.000'), false);

        $this->actingAs($this->admin)->get(route('admin.orders.show', $readyPaid))
            ->assertOk()
            ->assertSee(rawurlencode('siap diambil di toko. Pembayaran sudah lunas'), false);

        $this->actingAs($this->admin)->get(route('admin.orders.show', $waitingFile))
            ->assertOk()
            ->assertSee(rawurlencode('File desain untuk pesanan ini belum kami terima'), false);

        $this->actingAs($this->admin)->get(route('admin.orders.show', $revision))
            ->assertOk()
            ->assertSee(rawurlencode('perlu direvisi sebelum dicetak'), false)
            ->assertSee(rawurlencode('Resolusi pecah'), false);
    }

    public function test_full_printshop_order_to_report_workflow_end_to_end(): void
    {
        Storage::fake('local');
        $branch = Branch::firstOrFail();

        // 1. Pelanggan membuka beranda, katalog, dan detail produk spanduk.
        $this->get(route('home'))->assertOk();
        $this->get(route('catalog.index'))->assertOk();
        $this->get(route('products.show', $this->spanduk->slug))
            ->assertOk()
            ->assertSee($this->spanduk->name);

        // 2. Pelanggan tambah spanduk dengan file PDF ke keranjang dan checkout tunai.
        $this->actingAs($this->customer)->post(route('cart.store'), [
            'product_id' => $this->spanduk->id,
            'qty' => 1,
            'length' => 2,
            'width' => 1,
            'upload_mode' => 'now',
            'design_file' => UploadedFile::fake()->create('desain-spanduk.pdf', 150, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'branch_id' => $branch->id,
            'payment_method' => Order::PAYMENT_METHOD_CASH,
            'recipient_name' => 'Rina Pelanggan',
            'recipient_phone' => '081234567899',
        ])->assertRedirect();

        $order = Order::where('user_id', $this->customer->id)->latest('id')->firstOrFail();
        $item = $order->items()->firstOrFail();
        $dpAmount = (int) $order->down_payment_amount;
        $remainingAmount = $order->total_amount - $dpAmount;

        $this->assertSame(Order::STATUS_WAITING_PAYMENT, $order->status);
        $this->assertSame(Order::downPaymentFor($order->total_amount), $dpAmount);
        $this->assertNull($order->queued_at);

        // 3. Admin cek dashboard awal: 1 file belum dicek, 0 antrean.
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('queueTotal', 0)
            ->assertSeeInOrder(['1', 'pesanan dengan file belum dicek'])
            ->assertDontSee('pesanan di antrean');

        // 4. Admin catat DP tunai -> masuk antrean.
        $this->actingAs($this->admin)->post(route('admin.orders.cash', $order), ['jenis' => 'dp'])
            ->assertRedirect();
        $this->actingAs($this->admin)->get(route('admin.queue.index'))
            ->assertOk()
            ->assertSee($order->order_number);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('queueTotal', 1)
            ->assertSeeInOrder(['1', 'pesanan di antrean']);

        // 5. Admin pratinjau file desain inline.
        $preview = $this->actingAs($this->admin)->get(route('admin.orders.items.preview', [$order, $item]));
        $preview->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', (string) $preview->headers->get('Content-Disposition'));

        // 6. Tidak bisa diproses sebelum file dicek.
        $this->actingAs($this->admin)->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_PROCESSING])
            ->assertSessionHasErrors('status');

        // 7. Setujui file -> badge file belum dicek di dashboard langsung hilang (tidak stale).
        $this->actingAs($this->admin)->post(route('admin.orders.items.review', [$order, $item]), ['keputusan' => 'ok'])
            ->assertRedirect(route('admin.orders.show', $order));
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('pesanan dengan file belum dicek');

        // 8. Majukan status dari antrean: Diproses -> Siap Diambil.
        $this->actingAs($this->admin)->patch(route('admin.orders.status', $order), [
            'status' => Order::STATUS_PROCESSING,
            'kembali' => 'antrean',
        ])->assertRedirect(route('admin.queue.index'));

        $this->actingAs($this->admin)->patch(route('admin.orders.status', $order), [
            'status' => Order::STATUS_READY_OR_SHIPPED,
            'kembali' => 'antrean',
        ])->assertRedirect(route('admin.queue.index'));

        $this->actingAs($this->admin)->get(route('admin.queue.index'))
            ->assertOk()
            ->assertSee('Antrean kosong.');

        $formattedRemaining = 'Rp '.number_format($remainingAmount, 0, ',', '.');
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('queueTotal', 0)
            ->assertSee('Siap diambil, belum lunas')
            ->assertSee($order->order_number)
            ->assertSee($formattedRemaining);

        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee(rawurlencode("siap diambil di toko. Sisa pembayaran saat ambil: {$formattedRemaining}"), false);

        // 9. Cetak nota PDF inline saat status DP sebagian.
        $notaInline = $this->actingAs($this->admin)->get(route('admin.orders.receipt', ['order' => $order, 'inline' => 1]));
        $notaInline->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $notaInline->headers->get('content-type'));
        $this->assertStringContainsString('inline', (string) $notaInline->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $notaInline->getContent());

        // 10. Pelunasan tunai -> masuk laporan penjualan dan ekspor CSV.
        $this->actingAs($this->admin)->post(route('admin.orders.cash', $order), ['jenis' => 'lunas'])
            ->assertRedirect();
        $this->actingAs($this->admin)->get(route('admin.reports.index', ['periode' => 'bulan-ini']))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['orders_count'] === 1 && $summary['revenue'] === $order->total_amount);

        $csv = $this->actingAs($this->admin)->get(route('admin.reports.export', ['periode' => 'bulan-ini']));
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString($order->order_number, $csv->streamedContent());

        // 11. Catat pengeluaran, filter, lalu verifikasi laba kotor berkurang di laporan dan dashboard.
        $expenseAmount = 10000;
        $this->actingAs($this->admin)->post(route('admin.expenses.store'), [
            'spent_on' => '2026-12-10',
            'category' => Expense::CATEGORY_MATERIAL,
            'amount' => '10.000',
            'notes' => 'Tinta printer e2e',
        ])->assertRedirect(route('admin.expenses.index'));

        $this->actingAs($this->admin)->get(route('admin.expenses.index', [
            'kategori' => Expense::CATEGORY_MATERIAL,
            'bulan' => '2026-12',
            'q' => 'e2e',
        ]))->assertOk()
            ->assertViewHas('filteredTotal', $expenseAmount)
            ->assertSee('Tinta printer e2e');

        $expectedProfit = $order->total_amount - $expenseAmount;
        $this->actingAs($this->admin)->get(route('admin.reports.index', ['periode' => 'bulan-ini']))
            ->assertOk()
            ->assertViewHas('grossProfit', $expectedProfit);
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('monthGrossProfit', $expectedProfit);

        // 12. Ubah cabang utama dengan google_maps_url -> tetap tampil di beranda.
        $mapsUrl = 'https://maps.google.com/?q=Cipta+Jaya+Printing+E2E';
        $this->actingAs($this->admin)->put(route('admin.branches.update', $branch), [
            'name' => $branch->name,
            'city' => $branch->city,
            'address' => $branch->address,
            'phone' => $branch->phone,
            'whatsapp' => $branch->whatsapp,
            'google_maps_url' => $mapsUrl,
            'operational_hours' => $branch->operational_hours,
            'sort_order' => $branch->sort_order,
            'is_main' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('admin.branches.index'));

        $this->assertSame($mapsUrl, $branch->fresh()->google_maps_url);
        Once::flush();
        $this->get(route('home'))->assertOk()->assertSee($mapsUrl, false);

        // 13. Semua modul CRUD admin merespons 200 OK.
        foreach ([
            route('admin.products.index'),
            route('admin.categories.index'),
            route('admin.banners.index'),
            route('admin.branches.index'),
            route('admin.settings.edit'),
        ] as $moduleUrl) {
            $this->actingAs($this->admin)->get($moduleUrl)->assertOk();
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createOrder(
        string $orderNumber,
        array $attributes,
        Product $product,
        bool $withFile,
        ?string $reviewStatus = null,
    ): Order {
        $total = (int) ($attributes['total_amount'] ?? 20000);
        $order = Order::create(array_merge([
            'user_id' => $this->customer->id,
            'order_number' => $orderNumber,
            'status' => Order::STATUS_WAITING_PAYMENT,
            'delivery_method' => Order::DELIVERY_PICKUP,
            'branch_id' => Branch::first()?->id,
            'branch_snapshot' => 'Cipta Jaya Printing',
            'recipient_name' => 'Pelanggan '.$orderNumber,
            'recipient_phone' => '081234567890',
            'subtotal_amount' => $total,
            'shipping_cost' => 0,
            'total_amount' => $total,
            'payment_status' => Order::PAYMENT_UNPAID,
            'payment_method' => Order::PAYMENT_METHOD_CASH,
            'amount_paid' => 0,
        ], $attributes));

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'pricing_type' => $product->pricing_type,
            'unit_label' => $product->unit_label,
            'qty' => 1,
            'unit_price' => $total,
            'finishing_total' => 0,
            'subtotal' => $total,
            'design_file_path' => $withFile ? "design-files/orders/{$orderNumber}/file.pdf" : null,
            'design_file_name' => $withFile ? 'file.pdf' : null,
            'design_file_mime' => $withFile ? 'application/pdf' : null,
            'file_review_status' => $reviewStatus,
        ]);

        return $order;
    }
}
