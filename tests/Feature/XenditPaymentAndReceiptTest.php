<?php

namespace Tests\Feature;

use App\Mail\OrderReceiptMail;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class XenditPaymentAndReceiptTest extends TestCase
{
    use RefreshDatabase;

    private string $secretKey = 'xnd_development_test_secret_key';

    private string $webhookToken = 'xendit_webhook_test_token_123';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.admin_email_domain', 'tokoanda.com');
        config()->set('auth.admin_email', 'owner@tokoanda.com');
        config()->set('auth.admin_password', 'temporary-test-pass');
        config()->set('xendit.secret_key', $this->secretKey);
        config()->set('xendit.webhook_token', $this->webhookToken);
        config()->set('xendit.base_url', 'https://api.xendit.co');

        $this->seed(DatabaseSeeder::class);
        // Test ini untuk pembayaran penuh sekali bayar. DP untuk produk mitra diuji di CashAndDownPaymentTest.
        Product::query()->update(['is_partner_made' => false]);
    }

    public function test_webhook_rejects_missing_or_invalid_callback_token_with_403(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $order = $this->createOrderForCustomer($customer, withFile: true);

        $payload = [
            'id' => 'inv_invalid_001',
            'external_id' => $order->order_number,
            'status' => 'PAID',
            'amount' => $order->total_amount,
            'paid_amount' => $order->total_amount,
            'payment_method' => 'QR_CODE',
            'payment_channel' => 'QRIS',
        ];

        $this->postJson(route('xendit.webhook'), $payload)->assertForbidden();

        $this->withHeaders(['x-callback-token' => 'wrong-token'])
            ->postJson(route('xendit.webhook'), $payload)
            ->assertForbidden();

        $order->refresh();
        $this->assertSame(Order::PAYMENT_UNPAID, $order->payment_status);
        $this->assertSame(Order::STATUS_WAITING_PAYMENT, $order->status);
        $this->assertDatabaseCount('payments', 0);
        Mail::assertNothingQueued();
    }

    public function test_webhook_rejects_mismatched_amount_even_with_valid_callback_token(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $order = $this->createOrderForCustomer($customer, withFile: true);

        $response = $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), [
                'id' => 'inv_tampered_amount',
                'external_id' => $order->order_number,
                'status' => 'PAID',
                'amount' => 1000,
                'paid_amount' => 1000,
                'payment_method' => 'QR_CODE',
                'payment_channel' => 'QRIS',
            ]);

        $response->assertUnprocessable();

        $order->refresh();
        $this->assertSame(Order::PAYMENT_UNPAID, $order->payment_status);
        $this->assertSame(Order::STATUS_WAITING_PAYMENT, $order->status);
        $this->assertDatabaseCount('payments', 0);
        Mail::assertNothingQueued();
    }

    public function test_valid_paid_webhook_updates_order_to_paid_and_queues_single_receipt(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $order = $this->createOrderForCustomer($customer, withFile: true);

        $payload = [
            'id' => 'inv_xendit_1001',
            'external_id' => $order->order_number,
            'status' => 'PAID',
            'amount' => $order->total_amount,
            'paid_amount' => $order->total_amount,
            'payment_method' => 'QR_CODE',
            'payment_channel' => 'QRIS',
        ];

        $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), $payload)
            ->assertOk()
            ->assertJson(['status' => 'paid']);

        $order->refresh();
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame('qr_code:qris', $order->payment_type);
        $this->assertSame('QRIS', $order->paymentTypeLabel());
        // Lunas online: Dibayar. Admin memindahkan ke Diproses setelah file dicek.
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->receipt_sent_at);

        $firstPaidAt = $order->paid_at?->toIso8601String();
        $firstSentAt = $order->receipt_sent_at?->toIso8601String();

        $payment = Payment::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('inv_xendit_1001', $payment->provider_transaction_id);
        $this->assertSame('qr_code:qris', $payment->payment_type);
        $this->assertSame($order->total_amount, $payment->gross_amount);
        $this->assertSame(Order::PAYMENT_PAID, $payment->status);
        $this->assertSame('PAID', $payment->raw_payload['status']);

        // Repeated PAID / SETTLED webhooks remain strictly idempotent
        $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), $payload)
            ->assertOk()
            ->assertJson(['status' => 'already_paid']);

        $settledPayload = array_merge($payload, ['status' => 'SETTLED']);
        $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), $settledPayload)
            ->assertOk()
            ->assertJson(['status' => 'already_paid']);

        $order->refresh();
        $this->assertSame($firstPaidAt, $order->paid_at?->toIso8601String());
        $this->assertSame($firstSentAt, $order->receipt_sent_at?->toIso8601String());
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());

        Mail::assertQueued(OrderReceiptMail::class, 1);
    }

    public function test_duplicate_paid_webhooks_only_push_one_queue_job_using_queue_fake(): void
    {
        Queue::fake();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $order = $this->createOrderForCustomer($customer, withFile: true);

        $payload = [
            'id' => 'inv_xendit_queue_1',
            'external_id' => $order->order_number,
            'status' => 'SETTLED',
            'amount' => $order->total_amount,
            'paid_amount' => $order->total_amount,
            'payment_method' => 'BANK_TRANSFER',
            'payment_channel' => 'BCA',
        ];

        $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), $payload)
            ->assertOk();

        $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), $payload)
            ->assertOk();

        Queue::assertPushed(SendQueuedMailable::class, 1);
    }

    public function test_paid_order_without_design_file_keeps_waiting_file_status_until_uploaded(): void
    {
        Mail::fake();
        Storage::fake('local');

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $order = $this->createOrderForCustomer($customer, withFile: false);
        $item = $order->items()->firstOrFail();

        $this->assertSame(Order::STATUS_WAITING_FILE, $order->status);

        $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), [
                'id' => 'inv_wait_file',
                'external_id' => $order->order_number,
                'status' => 'PAID',
                'amount' => $order->total_amount,
                'paid_amount' => $order->total_amount,
                'payment_method' => 'EWALLET',
                'payment_channel' => 'OVO',
            ])
            ->assertOk();

        $order->refresh();
        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertSame(Order::STATUS_WAITING_FILE, $order->status);
        Mail::assertQueued(OrderReceiptMail::class, 1);

        $pdf = UploadedFile::fake()->create('desain-susulan.pdf', 300, 'application/pdf');
        $this->actingAs($customer)->post(route('orders.items.upload', [$order, $item]), [
            'design_file' => $pdf,
        ])->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
    }

    public function test_expired_and_failed_webhooks_clear_payment_url_and_do_not_queue_receipt(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $expiredOrder = $this->createOrderForCustomer($customer, withFile: true);
        $expiredOrder->update(['payment_url' => 'https://checkout.xendit.co/web/expired-1']);

        $failedOrder = $this->createOrderForCustomer($customer, withFile: true);
        $failedOrder->update(['payment_url' => 'https://checkout.xendit.co/web/failed-1']);

        $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), [
                'id' => 'inv_exp_1',
                'external_id' => $expiredOrder->order_number,
                'status' => 'EXPIRED',
                'amount' => $expiredOrder->total_amount,
                'paid_amount' => 0,
                'payment_method' => 'BANK_TRANSFER',
                'payment_channel' => 'BRI',
            ])
            ->assertOk();

        $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), [
                'id' => 'inv_fail_1',
                'external_id' => $failedOrder->order_number,
                'status' => 'FAILED',
                'amount' => $failedOrder->total_amount,
                'payment_method' => 'CREDIT_CARD',
            ])
            ->assertOk();

        $expiredOrder->refresh();
        $failedOrder->refresh();

        $this->assertSame(Order::PAYMENT_EXPIRED, $expiredOrder->payment_status);
        $this->assertNull($expiredOrder->payment_url);
        $this->assertNull($expiredOrder->receipt_sent_at);
        $this->assertFalse($expiredOrder->canBePaid());

        $this->assertSame(Order::PAYMENT_FAILED, $failedOrder->payment_status);
        $this->assertNull($failedOrder->payment_url);
        $this->assertNull($failedOrder->receipt_sent_at);
        $this->assertTrue($failedOrder->canBePaid());

        Mail::assertNothingQueued();
    }

    public function test_pay_endpoint_creates_xendit_invoice_using_server_total_enforces_ownership_and_blocks_paid(): void
    {
        Http::fake([
            'https://api.xendit.co/v2/invoices' => Http::response([
                'id' => 'inv_xendit_created_999',
                'external_id' => 'ignored',
                'status' => 'PENDING',
                'invoice_url' => 'https://checkout.xendit.co/web/invoices/inv_xendit_created_999',
            ], 201),
        ]);

        $owner = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $intruder = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $meteranProduct = Product::where('pricing_type', Product::PRICING_METERAN)->firstOrFail();

        $this->actingAs($owner)->post('/cart', [
            'product_id' => $meteranProduct->id,
            'qty' => 2,
            'length' => 1.5,
            'width' => 1.2,
            'upload_mode' => 'later',
        ]);

        $this->actingAs($owner)->post('/checkout', [
            'payment_method' => Order::PAYMENT_METHOD_ONLINE,
            'branch_id' => Branch::firstOrFail()->id,
            'recipient_name' => 'Pemesan Meteran',
            'recipient_phone' => '081234567890',
        ]);

        $order = Order::where('user_id', $owner->id)->latest('id')->firstOrFail();

        $this->actingAs($intruder)
            ->postJson(route('orders.pay', $order), ['amount' => 1])
            ->assertForbidden();

        $res = $this->actingAs($owner)
            ->postJson(route('orders.pay', $order), ['amount' => 100]);

        $res->assertOk()->assertJson([
            'payment_url' => 'https://checkout.xendit.co/web/invoices/inv_xendit_created_999',
            'order_number' => $order->order_number,
        ]);

        Http::assertSent(function (ClientRequest $request) use ($order, $owner): bool {
            $body = $request->data();
            $itemsSum = collect($body['items'] ?? [])->sum(
                fn (array $item): int => $item['price'] * $item['quantity']
            );
            $expectedAuth = 'Basic '.base64_encode($this->secretKey.':');

            return $request->url() === 'https://api.xendit.co/v2/invoices'
                && $request->header('Authorization')[0] === $expectedAuth
                && $body['external_id'] === $order->order_number
                && $body['amount'] === $order->total_amount
                && $body['payer_email'] === $owner->email
                && $itemsSum === $order->total_amount;
        });

        $order->refresh();
        $this->assertSame('inv_xendit_created_999', $order->xendit_invoice_id);
        $this->assertSame('https://checkout.xendit.co/web/invoices/inv_xendit_created_999', $order->payment_url);

        $order->update(['payment_status' => Order::PAYMENT_PAID, 'paid_at' => now()]);

        $this->actingAs($owner)
            ->postJson(route('orders.pay', $order))
            ->assertUnprocessable();
    }

    public function test_receipt_mailable_pdf_download_and_finish_redirect_never_trusts_client(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $other = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $order = $this->createOrderForCustomer($owner, withFile: true);

        $this->actingAs($owner)
            ->get(route('orders.show', ['order' => $order, 'payment' => 'finish']))
            ->assertOk()
            ->assertSee('Belum Dibayar')
            ->assertSee('Bayar online')
            ->assertDontSee('Unduh receipt (PDF)');

        $this->assertSame(Order::PAYMENT_UNPAID, $order->fresh()->payment_status);

        $this->actingAs($owner)->get(route('orders.receipt', $order))->assertForbidden();

        $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), [
                'id' => 'inv_receipt_1',
                'external_id' => $order->order_number,
                'status' => 'PAID',
                'amount' => $order->total_amount,
                'paid_amount' => $order->total_amount,
                'payment_method' => 'BANK_TRANSFER',
                'payment_channel' => 'BCA',
            ])
            ->assertOk();

        $order->refresh();

        $pdfResponse = $this->actingAs($owner)->get(route('orders.receipt', $order));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());

        $this->actingAs($other)->get(route('orders.receipt', $order))->assertForbidden();

        $mailable = new OrderReceiptMail($order);
        $siteName = Setting::getValue('site_name', 'PrintShop');
        $mailable->assertSeeInHtml($siteName);
        $mailable->assertSeeInHtml($order->order_number);
        $mailable->assertSeeInHtml('Transfer Bank (BCA)');
        $mailable->assertSeeInHtml(Setting::getValue('support_phone', '-'));
        $this->assertCount(1, $mailable->attachments());

        $this->actingAs($owner)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Pembayaran: Lunas')
            ->assertSee('Unduh receipt (PDF)')
            ->assertDontSee('Bayar online');
    }

    public function test_admin_can_filter_orders_by_payment_status_and_view_xendit_payment_details(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $paidOrder = $this->createOrderForCustomer($customer, withFile: true);
        $unpaidOrder = $this->createOrderForCustomer($customer, withFile: true);

        $this->withHeaders(['x-callback-token' => $this->webhookToken])
            ->postJson(route('xendit.webhook'), [
                'id' => 'inv_admin_check',
                'external_id' => $paidOrder->order_number,
                'status' => 'PAID',
                'amount' => $paidOrder->total_amount,
                'paid_amount' => $paidOrder->total_amount,
                'payment_method' => 'EWALLET',
                'payment_channel' => 'OVO',
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.orders.index', ['payment_status' => Order::PAYMENT_PAID]))
            ->assertOk()
            ->assertSee($paidOrder->order_number)
            ->assertSee('E-Wallet (OVO)')
            ->assertDontSee($unpaidOrder->order_number);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $paidOrder))
            ->assertOk()
            ->assertSee('Informasi Pembayaran')
            ->assertSee('E-Wallet (OVO)')
            ->assertSee('inv_admin_check');
    }

    private function createOrderForCustomer(User $customer, bool $withFile): Order
    {
        $product = Product::where('pricing_type', Product::PRICING_SATUAN)->firstOrFail();

        $file = null;
        if ($withFile) {
            Storage::fake('local');
            $file = UploadedFile::fake()->create('desain-siap.pdf', 150, 'application/pdf');
        }

        $this->actingAs($customer)->post('/cart', [
            'product_id' => $product->id,
            'qty' => 2,
            'upload_mode' => $withFile ? 'now' : 'later',
            ...($file ? ['design_file' => $file] : []),
        ]);

        $this->actingAs($customer)->post('/checkout', [
            'branch_id' => Branch::firstOrFail()->id,
            'payment_method' => Order::PAYMENT_METHOD_ONLINE,
            'recipient_name' => 'Pembeli Test',
            'recipient_phone' => '081234567890',
        ]);

        return Order::where('user_id', $customer->id)->latest('id')->firstOrFail();
    }
}
