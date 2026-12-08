<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Subcategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.admin_email_domain', 'tokoanda.com');
        config()->set('auth.admin_email', 'owner@tokoanda.com');
        config()->set('auth.admin_password', 'temporary-test-pass');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_routes_require_verified_admin_with_matching_domain(): void
    {
        $adminRoutes = [
            route('admin.dashboard'),
            route('admin.orders.index'),
            route('admin.products.index'),
            route('admin.categories.index'),
            route('admin.banners.index'),
            route('admin.settings.edit'),
            route('admin.branches.index'),
        ];

        foreach ($adminRoutes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        // Public registration cannot create admin accounts (test as guest)
        $registerResponse = $this->post('/register', [
            'name' => 'Penyusup',
            'email' => 'penyusup@tokoanda.com',
            'role' => User::ROLE_ADMIN,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $registerResponse->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'penyusup@tokoanda.com']);

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        foreach ($adminRoutes as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }

        $wrongDomainAdmin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'email' => 'admin@gmail.com',
        ]);
        $this->actingAs($wrongDomainAdmin)->get(route('admin.dashboard'))->assertForbidden();

        $customerWithAdminDomain = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'email' => 'staff@tokoanda.com',
        ]);
        $this->actingAs($customerWithAdminDomain)->get(route('admin.dashboard'))->assertForbidden();

        // Valid admin can open every admin module
        $admin = User::factory()->admin()->create();
        foreach ($adminRoutes as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_dashboard_displays_today_orders_paid_revenue_status_counts_and_latest_orders(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $nowJakarta = Carbon::create(2026, 11, 24, 14, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($nowJakarta);

        try {
            $todayMorningUtc = $nowJakarta->copy()->startOfDay()->addHours(9)->utc();
            $earlierThisMonthUtc = $nowJakarta->copy()->startOfMonth()->addDays(2)->utc();

            // Unpaid / waiting / cancelled orders today should count toward ordersTodayCount, NOT revenue
            $this->createOrderWithTimestamp($customer, 'PS-TEST-001', Order::STATUS_WAITING_FILE, 100000, $todayMorningUtc);
            $this->createOrderWithTimestamp($customer, 'PS-TEST-002', Order::STATUS_WAITING_PAYMENT, 200000, $todayMorningUtc);
            $this->createOrderWithTimestamp($customer, 'PS-TEST-003', Order::STATUS_CANCELLED, 300000, $todayMorningUtc);

            // Paid-and-above orders today: 150.000 + 250.000 = 400.000
            $this->createOrderWithTimestamp($customer, 'PS-TEST-004', Order::STATUS_PAID, 150000, $todayMorningUtc);
            $this->createOrderWithTimestamp($customer, 'PS-TEST-005', Order::STATUS_READY_OR_SHIPPED, 250000, $todayMorningUtc);

            // Earlier this month completed: + 500.000 => revenueMonth = 900.000
            $this->createOrderWithTimestamp($customer, 'PS-TEST-006', Order::STATUS_COMPLETED, 500000, $earlierThisMonthUtc);

            $response = $this->actingAs($admin)->get(route('admin.dashboard'));
            $response->assertOk()
                ->assertViewHas('ordersTodayCount', 5)
                ->assertViewHas('revenueToday', 400000)
                ->assertViewHas('revenueMonth', 900000)
                ->assertSee('Rp 400.000')
                ->assertSee('Rp 900.000')
                ->assertSee('PS-TEST-005');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_admin_can_crud_product_with_variants_tiers_finishing_and_public_images(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $category = Category::firstOrFail();
        $subcategory = Subcategory::where('category_id', $category->id)->first();

        $thumb = UploadedFile::fake()->image('poster-kilat.png', 600, 600);
        $gallery = UploadedFile::fake()->image('poster-detail.jpg', 600, 600);

        $createRes = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Poster A2 Custom Kilat',
            'sku' => 'PST-A2-KILAT',
            'category_id' => $category->id,
            'subcategory_id' => $subcategory?->id,
            'pricing_type' => Product::PRICING_SATUAN,
            'unit_label' => 'lembar',
            'base_price' => 25000,
            'min_order' => 1,
            'lead_time_days' => 2,
            'short_description' => 'Poster warna tajam kualitas studio.',
            'description' => '<p>Poster dicetak dengan mesin indoor resolusi tinggi.</p>',
            'sort_order' => 1,
            'is_featured' => '1',
            'is_active' => '1',
            'thumbnail_file' => $thumb,
            'gallery_files' => [$gallery],
            'variants' => [
                ['name' => 'Art Paper 150gsm', 'sku_suffix' => 'AP150', 'price_delta' => 0, 'is_default' => '1', 'is_active' => '1'],
                ['name' => 'Art Carton 260gsm', 'sku_suffix' => 'AC260', 'price_delta' => 5000, 'is_active' => '1'],
            ],
            'price_tiers' => [
                ['min_qty' => 10, 'max_qty' => 49, 'unit_price' => 22000],
                ['min_qty' => 50, 'max_qty' => '', 'unit_price' => 18000],
            ],
            'finishing_options' => [
                ['group_name' => 'Laminasi', 'name' => 'Laminasi Doff', 'price_type' => 'per_unit', 'price' => 3000],
            ],
        ]);

        $product = Product::where('sku', 'PST-A2-KILAT')->firstOrFail();
        $createRes->assertRedirect(route('admin.products.edit', $product));

        $this->assertStringStartsWith('/storage/products/', $product->thumbnail);
        Storage::disk('public')->assertExists(substr($product->thumbnail, strlen('/storage/')));
        $this->assertCount(2, $product->variants);
        $this->assertCount(2, $product->priceTiers);
        $this->assertCount(1, $product->finishingOptions);

        // Search product in admin list
        $this->actingAs($admin)->get(route('admin.products.index', ['q' => 'PST-A2-KILAT']))
            ->assertOk()
            ->assertSee('Poster A2 Custom Kilat');

        // Storefront immediately reflects the created product, variants, tiers, finishing, and photo
        $this->get(route('home'))->assertOk()->assertSee('Poster A2 Custom Kilat');
        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Poster A2 Custom Kilat')
            ->assertSee('Art Carton 260gsm')
            ->assertSee('Laminasi Doff')
            ->assertSee($product->thumbnail);

        // Update product name and price
        $updateRes = $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => 'Poster A2 Custom Premium',
            'sku' => 'PST-A2-KILAT',
            'category_id' => $category->id,
            'subcategory_id' => $subcategory?->id,
            'pricing_type' => Product::PRICING_SATUAN,
            'unit_label' => 'lembar',
            'base_price' => 28000,
            'min_order' => 1,
            'lead_time_days' => 2,
            'description' => '<p>Updated desc</p>',
            'is_featured' => '1',
            'is_active' => '1',
            'variants' => [
                ['name' => 'Art Paper 150gsm', 'price_delta' => 0, 'is_default' => '1', 'is_active' => '1'],
            ],
        ]);
        $updateRes->assertRedirect(route('admin.products.edit', $product));
        $this->assertSame('Poster A2 Custom Premium', $product->fresh()->name);

        // Delete product cleans up public image files
        $oldThumb = substr($product->thumbnail, strlen('/storage/'));
        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($oldThumb);
    }

    public function test_admin_can_crud_categories_and_subcategories_reflected_on_storefront(): void
    {
        $admin = User::factory()->admin()->create();

        $catRes = $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Kemasan & Dus',
            'icon' => 'gift',
            'sort_order' => 6,
            'is_active' => '1',
        ]);
        $category = Category::where('name', 'Kemasan & Dus')->firstOrFail();
        $catRes->assertRedirect(route('admin.categories.edit', $category));

        $subRes = $this->actingAs($admin)->post(route('admin.subcategories.store', $category), [
            'name' => 'Box Makanan Kraft',
            'sort_order' => 1,
            'is_active' => '1',
        ]);
        $subRes->assertRedirect(route('admin.categories.edit', $category));

        $subcategory = Subcategory::where('name', 'Box Makanan Kraft')->firstOrFail();

        $this->get(route('home'))->assertOk()->assertSee('Kemasan &amp; Dus', false);
        $this->get(route('categories.show', $category->slug))
            ->assertOk()
            ->assertSee('Box Makanan Kraft');

        $this->actingAs($admin)->delete(route('admin.subcategories.destroy', $subcategory))
            ->assertRedirect(route('admin.categories.edit', $category));
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));
    }

    public function test_admin_can_crud_banners_settings_and_branches_with_live_storefront_sync(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        // Reject invalid file extension on banner image
        $badBanner = UploadedFile::fake()->create('bad.pdf', 100, 'application/pdf');
        $this->actingAs($admin)->post(route('admin.banners.store'), [
            'position' => Banner::POSITION_HERO,
            'title' => 'Banner Invalid',
            'image' => $badBanner,
        ])->assertSessionHasErrors('image');

        // Upload valid hero banner and promo banner
        $heroImg = UploadedFile::fake()->image('hero-baru.webp', 1200, 450);
        $this->actingAs($admin)->post(route('admin.banners.store'), [
            'position' => Banner::POSITION_HERO,
            'title' => 'Diskon Cetak Brosur 40%',
            'subtitle' => 'Berlaku semua ukuran A4 & A5.',
            'badge_text' => 'FLASH PROMO',
            'cta_text' => 'Order Sekarang',
            'cta_url' => '/katalog',
            'sort_order' => 1,
            'is_active' => '1',
            'image' => $heroImg,
        ])->assertRedirect(route('admin.banners.index'));

        $promoImg = UploadedFile::fake()->image('promo-baru.png', 600, 300);
        $this->actingAs($admin)->post(route('admin.banners.store'), [
            'position' => Banner::POSITION_PROMO,
            'title' => 'Paket UMKM Hemat',
            'cta_text' => 'Cek Paket',
            'cta_url' => '/katalog',
            'sort_order' => 1,
            'is_active' => '1',
            'image' => $promoImg,
        ])->assertRedirect(route('admin.banners.index'));

        // Update store settings + upload logo
        $logoFile = UploadedFile::fake()->image('logo-toko.png', 240, 80);
        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'site_name' => 'PrintShop Nusantara',
            'logo' => $logoFile,
            'tagline' => 'Solusi Cetak Cepat & Tajam',
            'announcement' => 'Gratis Ongkir Surabaya & Jakarta Hari Ini',
            'store_address' => 'Jl. Tunjungan No. 88, Surabaya',
            'operational_hours' => 'Senin - Minggu 07:00 - 22:00 WIB',
            'support_phone' => '031-99887766',
            'support_email' => 'cs@printshop.test',
            'instagram_url' => 'https://instagram.com/printshop_id',
            'facebook_url' => 'https://facebook.com/printshop_id',
            'tiktok_url' => 'https://tiktok.com/@printshop_id',
            'footer_about' => 'Percetakan digital modern terpercaya se-Indonesia.',
            'payment_methods' => 'QRIS, BCA VA, Mandiri VA',
            'shipping_couriers' => 'Ambil Cabang, GoSend Instant, JNE',
        ])->assertRedirect(route('admin.settings.edit'));

        // Add branch
        $this->actingAs($admin)->post(route('admin.branches.store'), [
            'name' => 'Cabang Bandung Dago',
            'city' => 'Bandung',
            'address' => 'Jl. Ir. H. Juanda No. 55, Bandung',
            'phone' => '(022) 7788990',
            'whatsapp' => '081999888777',
            'operational_hours' => 'Senin - Sabtu 08:00 - 20:00',
            'sort_order' => 3,
            'is_active' => '1',
        ])->assertRedirect(route('admin.branches.index'));

        $logoSetting = Setting::where('key', 'site_logo')->value('value');
        $this->assertNotNull($logoSetting);
        Storage::disk('public')->assertExists(substr($logoSetting, strlen('/storage/')));

        // Verify storefront reflects banners, settings, logo, social links, payment/shipping, and new branch immediately
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('PrintShop Nusantara')
            ->assertSee($logoSetting)
            ->assertSee('Diskon Cetak Brosur 40%')
            ->assertSee('Paket UMKM Hemat')
            ->assertSee('Gratis Ongkir Surabaya & Jakarta Hari Ini')
            ->assertSee('Jl. Tunjungan No. 88, Surabaya')
            ->assertSee('Percetakan digital modern terpercaya se-Indonesia.')
            ->assertSee('QRIS')
            ->assertSee('GoSend Instant')
            ->assertSee('https://instagram.com/printshop_id')
            ->assertSee('Cabang Bandung Dago')
            ->assertSee('6281999888777');
    }

    public function test_admin_can_filter_orders_update_status_view_wa_link_and_download_private_file(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $otherCustomer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $product = Product::firstOrFail();

        Storage::disk('local')->put('designs/order-001/banner-toko.pdf', '%PDF-1.4 fake');

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'PS-20261124-9001',
            'status' => Order::STATUS_WAITING_PAYMENT,
            'delivery_method' => Order::DELIVERY_PICKUP,
            'branch_id' => Branch::first()?->id,
            'branch_snapshot' => 'Cabang Jakarta Pusat',
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'customer_notes' => 'Tolong dicek resolusinya ya.',
            'subtotal_amount' => 120000,
            'shipping_cost' => null,
            'total_amount' => 120000,
            'payment_status' => 'unpaid',
        ]);

        $item = $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'pricing_type' => $product->pricing_type,
            'unit_label' => $product->unit_label,
            'qty' => 2,
            'unit_price' => 60000,
            'finishing_total' => 0,
            'subtotal' => 120000,
            'design_file_path' => 'designs/order-001/banner-toko.pdf',
            'design_file_name' => 'banner-toko.pdf',
            'design_file_mime' => 'application/pdf',
            'design_file_size' => 13,
        ]);

        // Filter and search
        $this->actingAs($admin)->get(route('admin.orders.index', ['q' => 'PS-20261124-9001', 'status' => Order::STATUS_WAITING_PAYMENT]))
            ->assertOk()
            ->assertSee('PS-20261124-9001')
            ->assertSee('Budi Santoso');

        // Order detail shows WhatsApp link (6281234567890)
        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('Tolong dicek resolusinya ya.');

        // Admin downloads customer private design file
        $downloadRes = $this->actingAs($admin)->get(route('admin.orders.items.download', [$order, $item]));
        $downloadRes->assertOk();
        $downloadRes->assertDownload('banner-toko.pdf');

        // Non-admin customer cannot access admin download route
        $this->actingAs($otherCustomer)->get(route('admin.orders.items.download', [$order, $item]))
            ->assertForbidden();

        // Konfirmasi sebelum cetak: status tidak bisa maju sebelum file dicek.
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_READY_OR_SHIPPED])
            ->assertSessionHasErrors('status');
        $this->actingAs($admin)->post(route('admin.orders.items.review', [$order, $item]), ['keputusan' => 'ok'])
            ->assertRedirect(route('admin.orders.show', $order));

        // Update status to Siap Diambil/Dikirim
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => Order::STATUS_READY_OR_SHIPPED,
        ])->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(Order::STATUS_READY_OR_SHIPPED, $order->status);
        // Ubah status tidak lagi menandai lunas: uang masuk dicatat lewat Xendit atau tombol terima tunai.
        $this->assertSame(Order::PAYMENT_UNPAID, $order->payment_status);
        $this->assertNull($order->paid_at);

        // Status immediately reflected in customer transaction history & detail
        $this->actingAs($customer)->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Siap Diambil/Dikirim');
        $this->actingAs($customer)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Siap Diambil/Dikirim');
    }

    private function createOrderWithTimestamp(
        User $customer,
        string $orderNumber,
        string $status,
        int $totalAmount,
        Carbon $createdAtUtc,
    ): Order {
        $order = new Order([
            'user_id' => $customer->id,
            'order_number' => $orderNumber,
            'status' => $status,
            'delivery_method' => Order::DELIVERY_PICKUP,
            'recipient_name' => 'Pelanggan Test',
            'recipient_phone' => '081200000000',
            'subtotal_amount' => $totalAmount,
            'shipping_cost' => null,
            'total_amount' => $totalAmount,
            'payment_status' => in_array($status, Order::PAID_AND_ABOVE_STATUSES, true) ? 'paid' : 'unpaid',
            'paid_at' => in_array($status, Order::PAID_AND_ABOVE_STATUSES, true) ? $createdAtUtc : null,
        ]);
        $order->timestamps = false;
        $order->forceFill([
            'created_at' => $createdAtUtc,
            'updated_at' => $createdAtUtc,
        ])->save();

        return $order;
    }
}
