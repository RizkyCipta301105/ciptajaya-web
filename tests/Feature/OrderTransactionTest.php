<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderTransactionTest extends TestCase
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

    public function test_customer_can_filter_orders_download_own_file_and_upload_missing_file(): void
    {
        Storage::fake('local');

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $product = Product::where('slug', 'stiker-a3-bontak-vinyl-transparan')->firstOrFail();

        $this->actingAs($customer)->post('/cart', [
            'product_id' => $product->id,
            'qty' => 10,
            'upload_mode' => 'later',
        ]);

        $this->actingAs($customer)->post('/checkout', [
            'branch_id' => Branch::firstOrFail()->id,
            'payment_method' => Order::PAYMENT_METHOD_ONLINE,
            'recipient_name' => 'Ani Wijaya',
            'recipient_phone' => '081299988877',
        ]);

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $item = $order->items()->firstOrFail();
        $this->assertSame(Order::STATUS_WAITING_FILE, $order->status);

        // Filter orders by status
        $this->actingAs($customer)->get('/pesanan?status=menunggu_file')
            ->assertOk()
            ->assertSee($order->order_number);

        $this->actingAs($customer)->get('/pesanan?status=selesai')
            ->assertOk()
            ->assertDontSee($order->order_number);

        // Upload missing design file -> transitions order to menunggu_pembayaran
        $uploadedFile = UploadedFile::fake()->create('revisi-final.pdf', 400, 'application/pdf');
        $uploadRes = $this->actingAs($customer)->post(
            route('orders.items.upload', [$order, $item]),
            ['design_file' => $uploadedFile]
        );
        $uploadRes->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $item->refresh();
        $this->assertSame(Order::STATUS_WAITING_PAYMENT, $order->status);
        $this->assertSame('revisi-final.pdf', $item->design_file_name);
        Storage::disk('local')->assertExists($item->design_file_path);

        // Download own design file
        $downloadRes = $this->actingAs($customer)->get(route('orders.items.download', [$order, $item]));
        $downloadRes->assertOk();
        $downloadRes->assertDownload('revisi-final.pdf');
    }

    public function test_customer_cannot_view_download_or_upload_another_customers_order(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $intruder = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $product = Product::where('slug', 'stiker-a3-bontak-vinyl-transparan')->firstOrFail();

        $pdf = UploadedFile::fake()->create('rahasia-klien.pdf', 250, 'application/pdf');
        $this->actingAs($owner)->post('/cart', [
            'product_id' => $product->id,
            'qty' => 1,
            'upload_mode' => 'now',
            'design_file' => $pdf,
        ]);

        $this->actingAs($owner)->post('/checkout', [
            'branch_id' => Branch::firstOrFail()->id,
            'payment_method' => Order::PAYMENT_METHOD_ONLINE,
            'recipient_name' => 'Pemilik Sah',
            'recipient_phone' => '081111222333',
        ]);

        $order = Order::where('user_id', $owner->id)->firstOrFail();
        $item = $order->items()->firstOrFail();

        // Intruder cannot see in /pesanan list or view detail
        $this->actingAs($intruder)->get('/pesanan')->assertDontSee($order->order_number);
        $this->actingAs($intruder)->get(route('orders.show', $order))->assertForbidden();

        // Intruder cannot download or upload file on owner's order
        $this->actingAs($intruder)->get(route('orders.items.download', [$order, $item]))->assertForbidden();

        $spoofFile = UploadedFile::fake()->create('spoof.pdf', 100, 'application/pdf');
        $this->actingAs($intruder)->post(
            route('orders.items.upload', [$order, $item]),
            ['design_file' => $spoofFile]
        )->assertForbidden();
    }
}
