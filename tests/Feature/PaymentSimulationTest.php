<?php

namespace Tests\Feature;

use App\Mail\OrderReceiptMail;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\PaymentGateway;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Mode simulasi: demo bayar online tanpa akun gateway, hanya di APP_ENV local atau testing.
 */
class PaymentSimulationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.admin_email_domain', 'tokoanda.com');
        config()->set('auth.admin_email', 'owner@tokoanda.com');
        config()->set('auth.admin_password', 'temporary-test-pass');
        config()->set('payment.gateway', PaymentGateway::SIMULATION);
        config()->set('xendit.secret_key', '');

        $this->seed(DatabaseSeeder::class);
        $this->customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        Http::preventStrayRequests();
    }

    public function test_simulated_down_payment_then_settlement_goes_through_the_normal_payment_flow(): void
    {
        Mail::fake();
        $order = $this->partnerOrder();
        $dp = $order->down_payment_amount;

        $payUrl = $this->actingAs($this->customer)
            ->postJson(route('orders.pay', $order))
            ->assertOk()
            ->json('payment_url');
        $this->assertSame(route('payment-simulation.show', $order), $payUrl);

        $this->actingAs($this->customer)
            ->get($payUrl)
            ->assertOk()
            ->assertSee('Ini halaman simulasi untuk demo. Tidak ada uang yang ditarik.')
            ->assertSee('DP 50%')
            ->assertSee('Rp '.number_format($dp, 0, ',', '.'));

        $this->actingAs($this->customer)
            ->post(route('payment-simulation.complete', $order), ['hasil' => 'berhasil'])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(Order::PAYMENT_PARTIAL, $order->payment_status);
        $this->assertSame($dp, $order->amount_paid);
        $this->assertSame(Order::STATUS_QUEUED, $order->status);
        $this->assertNull($order->payment_url);

        // Tagihan yang sudah selesai tidak bisa dibayar dua kali.
        $this->actingAs($this->customer)
            ->post(route('payment-simulation.complete', $order), ['hasil' => 'berhasil'])
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');
        $this->assertSame($dp, $order->fresh()->amount_paid);

        // Pelunasan.
        $this->actingAs($this->customer)->postJson(route('orders.pay', $order))->assertOk();
        $this->actingAs($this->customer)->post(route('payment-simulation.complete', $order), ['hasil' => 'berhasil']);

        $order->refresh();
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame($order->total_amount, $order->amount_paid);
        $this->assertSame('Simulasi (demo)', $order->paymentTypeLabel());
        $this->assertSame(['dp', 'remaining'], Payment::orderBy('id')->pluck('purpose')->all());
        $this->assertSame(['simulasi', 'simulasi'], Payment::orderBy('id')->pluck('method')->all());
        Mail::assertQueued(OrderReceiptMail::class, 1);
    }

    public function test_failed_or_expired_simulation_records_no_money(): void
    {
        $order = $this->partnerOrder();

        $this->actingAs($this->customer)->postJson(route('orders.pay', $order))->assertOk();
        $this->actingAs($this->customer)
            ->post(route('payment-simulation.complete', $order), ['hasil' => 'gagal'])
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertSame(Order::PAYMENT_FAILED, $order->payment_status);
        $this->assertSame(0, $order->amount_paid);
        $this->assertTrue($order->canBePaid());

        $this->actingAs($this->customer)->postJson(route('orders.pay', $order))->assertOk();
        $this->actingAs($this->customer)->post(route('payment-simulation.complete', $order), ['hasil' => 'kedaluwarsa']);

        $this->assertSame(Order::PAYMENT_EXPIRED, $order->fresh()->payment_status);
        $this->assertSame(0, Payment::count());

        $this->actingAs($this->customer)
            ->post(route('payment-simulation.complete', $order), ['hasil' => 'curang'])
            ->assertSessionHasErrors('hasil');
    }

    public function test_only_the_order_owner_can_use_the_simulation(): void
    {
        $order = $this->partnerOrder();
        $this->actingAs($this->customer)->postJson(route('orders.pay', $order))->assertOk();

        $intruder = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($intruder)->get(route('payment-simulation.show', $order))->assertForbidden();
        $this->actingAs($intruder)->post(route('payment-simulation.complete', $order), ['hasil' => 'berhasil'])->assertForbidden();
        $this->assertSame(0, $order->fresh()->amount_paid);
    }

    public function test_simulation_is_disabled_outside_local_environment(): void
    {
        $order = $this->partnerOrder();
        $this->app['env'] = 'production';
        // Di luar env testing, Laravel kembali memeriksa token CSRF; yang diuji di sini aturan simulasinya.
        $this->withoutMiddleware(PreventRequestForgery::class);

        $this->assertFalse(PaymentGateway::isSimulation());

        $this->actingAs($this->customer)
            ->postJson(route('orders.pay', $order))
            ->assertStatus(503);

        $this->actingAs($this->customer)->get(route('payment-simulation.show', $order))->assertNotFound();
        $this->actingAs($this->customer)->post(route('payment-simulation.complete', $order), ['hasil' => 'berhasil'])->assertNotFound();
        $this->assertSame(0, $order->fresh()->amount_paid);
    }

    public function test_pages_say_payment_is_simulated(): void
    {
        $order = $this->partnerOrder();

        $this->actingAs($this->customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Mode demo: pembayaran disimulasikan, tidak ada uang yang ditarik.')
            ->assertSee('Online (simulasi demo)')
            ->assertDontSee('Lewat Xendit')
            ->assertDontSee('Online (Xendit)')
            ->assertSee('Perkiraan dihitung dari tanggal DP masuk ditambah lama pengerjaan produk.');
    }

    /**
     * Pesanan spanduk (dikerjakan mitra, wajib DP) dengan file lengkap, bayar online.
     */
    private function partnerOrder(): Order
    {
        $product = Product::where('slug', 'spanduk-flexi-china-280gr')->firstOrFail();

        $this->actingAs($this->customer)->post(route('cart.store'), [
            'product_id' => $product->id,
            'qty' => 1,
            'length' => 2,
            'width' => 1,
            'upload_mode' => 'later',
        ]);
        $this->actingAs($this->customer)->post(route('checkout.store'), [
            'branch_id' => Branch::firstOrFail()->id,
            'payment_method' => Order::PAYMENT_METHOD_ONLINE,
            'recipient_name' => 'Pelanggan Uji',
            'recipient_phone' => '081234567890',
        ]);

        $order = Order::where('user_id', $this->customer->id)->latest('id')->firstOrFail();
        $order->items()->update(['design_file_path' => "design-files/orders/{$order->order_number}/file.pdf", 'design_file_name' => 'file.pdf']);
        $order->update(['status' => Order::STATUS_WAITING_PAYMENT]);

        return $order->fresh();
    }
}
