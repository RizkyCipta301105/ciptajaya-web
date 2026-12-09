<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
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

    public function test_guest_can_add_satuan_and_meteran_items_with_server_side_pricing(): void
    {
        Storage::fake('local');

        $satuan = Product::where('slug', 'stiker-a3-bontak-vinyl-transparan')->firstOrFail();
        $meteran = Product::where('slug', 'spanduk-flexi-china-280gr')->firstOrFail();
        $vinylVariant = $satuan->variants()->where('sku_suffix', 'VNL')->firstOrFail();

        // Attempt to tamper frontend unit_price & subtotal -> must be ignored by server!
        $designPdf = UploadedFile::fake()->create('desain-stiker.pdf', 512, 'application/pdf');
        $res1 = $this->post('/cart', [
            'product_id' => $satuan->id,
            'product_variant_id' => $vinylVariant->id,
            'qty' => 10,
            'upload_mode' => 'now',
            'design_file' => $designPdf,
            'unit_price' => 1,
            'subtotal' => 1,
        ]);
        $res1->assertRedirect(route('cart.index'));

        // Add meteran item with upload_mode=later (2.5m x 2.0m = 5m² * qty 2 = 10m² @ Rp 18.000 = Rp 180.000)
        $res2 = $this->post('/cart', [
            'product_id' => $meteran->id,
            'qty' => 2,
            'length' => 2.5,
            'width' => 2.0,
            'upload_mode' => 'later',
            'notes' => 'Mata ayam keliling',
        ]);
        $res2->assertRedirect(route('cart.index'));

        $cartRes = $this->get('/cart');
        $cartRes->assertOk();
        $cartRes->assertSee('Stiker A3+ Bontak / Vinyl / Transparan');
        $cartRes->assertSee('desain-stiker.pdf');
        $cartRes->assertSee('Spanduk Flexi China 280gr');
        $cartRes->assertSee('Upload nanti / via WhatsApp');
        // Stiker vinyl (5.000 + 3.500 = 8.500 * 10 = 85.000) + spanduk 10m² (180.000) = 265.000
        $cartRes->assertSee('Rp 265.000');

        $guestCart = session('guest_cart');
        $this->assertCount(2, $guestCart);
        $firstKey = array_key_first($guestCart);
        Storage::disk('local')->assertExists($guestCart[$firstKey]['design_file_path']);
    }

    public function test_design_file_upload_validates_mime_extension_and_max_size(): void
    {
        Storage::fake('local');

        $product = Product::where('slug', 'stiker-a3-bontak-vinyl-transparan')->firstOrFail();

        $invalidFile = UploadedFile::fake()->create('script.php', 100, 'application/x-php');
        $this->from("/p/{$product->slug}")
            ->post('/cart', [
                'product_id' => $product->id,
                'qty' => 1,
                'upload_mode' => 'now',
                'design_file' => $invalidFile,
            ])
            ->assertSessionHasErrors('design_file');

        $oversizedFile = UploadedFile::fake()->create('huge.pdf', 52000, 'application/pdf');
        $this->from("/p/{$product->slug}")
            ->post('/cart', [
                'product_id' => $product->id,
                'qty' => 1,
                'upload_mode' => 'now',
                'design_file' => $oversizedFile,
            ])
            ->assertSessionHasErrors('design_file');
    }

    public function test_guest_checkout_redirects_to_login_and_merges_cart_back_to_checkout(): void
    {
        $product = Product::where('slug', 'stiker-a3-bontak-vinyl-transparan')->firstOrFail();
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        // Pre-existing DB cart item for this customer (qty 1)
        $this->actingAs($customer)->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
            'upload_mode' => 'later',
        ]);
        $this->post('/logout');

        // Guest adds 9 of the same no-file item, then clicks checkout
        $this->post('/cart', [
            'product_id' => $product->id,
            'qty' => 9,
            'upload_mode' => 'later',
        ]);

        $this->get('/checkout')->assertRedirect(route('login'));

        $loginRes = $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ]);

        $loginRes->assertRedirect(route('checkout.create'));
        $this->assertEmpty(session('guest_cart', []));

        // Merged into DB cart: 1 + 9 = 10 lembar @ Rp 5.000 (harga dari toko, tanpa harga grosir) = Rp 50.000
        $dbItem = CartItem::whereHas('cart', fn ($q) => $q->where('user_id', $customer->id))->firstOrFail();
        $this->assertSame(10, $dbItem->qty);
        $this->assertSame(5000, $dbItem->unit_price);
        $this->assertSame(50000, $dbItem->subtotal);
    }

    public function test_order_number_uses_wib_date_and_checkout_stepper_marks_checkout_step(): void
    {
        // 23.30 UTC tanggal 8 = 06.30 WIB tanggal 9.
        $this->travelTo(Carbon::parse('2026-12-08 23:30:00', 'UTC'));

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $product = Product::where('slug', 'fotokopi')->firstOrFail();

        $this->actingAs($customer)->post('/cart', [
            'product_id' => $product->id,
            'qty' => 5,
            'upload_mode' => 'later',
        ]);

        $this->actingAs($customer)->get('/checkout')
            ->assertOk()
            ->assertSee('Checkout')
            ->assertDontSee('>Login<', false);

        $this->actingAs($customer)->post('/checkout', [
            'branch_id' => Branch::firstOrFail()->id,
            'payment_method' => Order::PAYMENT_METHOD_CASH,
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
        ])->assertRedirect();

        $order = Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertStringStartsWith('PS-20261209-', $order->order_number);
    }

    public function test_checkout_does_not_require_verified_email_and_creates_order_with_waiting_file_or_waiting_payment_status(): void
    {
        Storage::fake('local');

        $unverified = User::factory()->unverified()->create(['role' => User::ROLE_CUSTOMER]);
        // Verifikasi email tidak wajib untuk pesan: keranjang kosong diarahkan ke keranjang, bukan ke halaman verifikasi.
        $this->actingAs($unverified)->get('/checkout')->assertRedirect(route('cart.index'));

        $verified = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $product = Product::where('slug', 'stiker-a3-bontak-vinyl-transparan')->firstOrFail();
        $branch = Branch::firstOrFail();

        // Scenario A: item without design file -> status becomes menunggu_file
        $this->actingAs($verified)->post('/cart', [
            'product_id' => $product->id,
            'qty' => 10,
            'upload_mode' => 'later',
        ]);

        $deliveryOrderRes = $this->actingAs($verified)->post('/checkout', [
            'branch_id' => Branch::firstOrFail()->id,
            'payment_method' => Order::PAYMENT_METHOD_ONLINE,
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'customer_notes' => 'Kirim sore hari',
        ]);

        $waitingFileOrder = Order::where('user_id', $verified->id)->latest('id')->firstOrFail();
        $deliveryOrderRes->assertRedirect(route('orders.show', $waitingFileOrder));
        $this->assertStringStartsWith('PS-', $waitingFileOrder->order_number);
        $this->assertSame(Order::STATUS_WAITING_FILE, $waitingFileOrder->status);
        $this->assertSame(0, $waitingFileOrder->shipping_cost);
        $this->assertSame(Order::DELIVERY_PICKUP, $waitingFileOrder->delivery_method);
        $this->assertSame(50000, $waitingFileOrder->total_amount);
        // Stiker dikerjakan mitra: wajib DP 50%.
        $this->assertSame(25000, $waitingFileOrder->down_payment_amount);
        $this->assertSame(0, CartItem::whereHas('cart', fn ($q) => $q->where('user_id', $verified->id))->count());

        $this->actingAs($verified)->get(route('orders.show', $waitingFileOrder))
            ->assertOk()
            ->assertSee('Bayar DP online')
            ->assertSee('Rp 25.000')
            ->assertSee('Belum Dibayar');

        // Scenario B: item with design file, bayar online -> status menunggu_pembayaran
        $pdf = UploadedFile::fake()->create('siap-cetak.pdf', 300, 'application/pdf');
        $this->actingAs($verified)->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
            'upload_mode' => 'now',
            'design_file' => $pdf,
        ]);

        $this->actingAs($verified)->post('/checkout', [
            'payment_method' => Order::PAYMENT_METHOD_ONLINE,
            'branch_id' => $branch->id,
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
        ])->assertRedirect();

        $waitingPaymentOrder = Order::where('user_id', $verified->id)->latest('id')->firstOrFail();
        $this->assertSame(Order::STATUS_WAITING_PAYMENT, $waitingPaymentOrder->status);
        $this->assertSame(0, $waitingPaymentOrder->shipping_cost);
        $orderItem = $waitingPaymentOrder->items()->firstOrFail();
        Storage::disk('local')->assertExists($orderItem->design_file_path);
    }
}
