<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\AuditLogger;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Monolog\Formatter\JsonFormatter;
use Tests\TestCase;

class ObservabilityAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_id_is_generated_propagated_and_sanitized(): void
    {
        Context::flush();

        $generatedResponse = $this->get(route('health'));
        $generatedId = (string) $generatedResponse->headers->get('X-Request-Id');

        $generatedResponse->assertOk();
        $this->assertTrue(Str::isUuid($generatedId));
        $this->assertSame($generatedId, Context::get('request_id'));

        Context::flush();

        $customId = 'trace-abc_123.99';
        $propagatedResponse = $this->withHeader('X-Request-Id', $customId)->get(route('health'));
        $propagatedResponse->assertOk()->assertHeader('X-Request-Id', $customId);
        $this->assertSame($customId, Context::get('request_id'));

        Context::flush();

        $invalidResponse = $this->withHeader('X-Request-Id', 'bad header!')->get(route('health'));
        $replacedId = (string) $invalidResponse->headers->get('X-Request-Id');
        $this->assertTrue(Str::isUuid($replacedId));
        $this->assertNotSame('bad header!', $replacedId);

        Context::flush();

        $shortResponse = $this->withHeader('X-Request-Id', 'short')->get(route('health'));
        $shortReplacedId = (string) $shortResponse->headers->get('X-Request-Id');
        $this->assertTrue(Str::isUuid($shortReplacedId));
        $this->assertNotSame('short', $shortReplacedId);
    }

    public function test_security_headers_are_attached_to_responses_and_hsts_on_https(): void
    {
        $httpResponse = $this->get(route('health'));

        $httpResponse->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');

        $this->assertFalse($httpResponse->headers->has('Strict-Transport-Security'));

        $httpsResponse = $this->get('https://printshop.test/health');
        $httpsResponse->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_stderr_json_logging_channel_uses_json_formatter(): void
    {
        $logger = Log::channel('stderr_json')->getLogger();
        $handlers = $logger->getHandlers();

        $this->assertNotEmpty($handlers);
        $this->assertInstanceOf(JsonFormatter::class, $handlers[0]->getFormatter());
    }

    public function test_audit_logger_strips_sensitive_keys_before_logging(): void
    {
        Log::shouldReceive('log')
            ->once()
            ->with(
                'info',
                'audit.security.test',
                \Mockery::on(function (array $context): bool {
                    return ($context['audit'] ?? false) === true
                        && ($context['event'] ?? null) === 'security.test'
                        && ($context['user_id'] ?? null) === 5
                        && ! array_key_exists('password', $context)
                        && ! array_key_exists('secret', $context)
                        && ! array_key_exists('token', $context)
                        && ($context['nested']['ok'] ?? false) === true
                        && ! array_key_exists('token', $context['nested'])
                        && ! array_key_exists('recovery_codes', $context['nested']);
                }),
            );

        AuditLogger::record('security.test', [
            'user_id' => 5,
            'password' => 'secret-pass',
            'secret' => 'totp-secret',
            'token' => 'webhook-token',
            'nested' => [
                'token' => 'nested-token',
                'recovery_codes' => ['AAAA-BBBB'],
                'ok' => true,
            ],
        ]);
    }

    public function test_checkout_and_xendit_webhook_routes_enforce_rate_limits(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        config()->set('xendit.webhook_token', 'valid-token-for-test');

        RateLimiter::clear(md5('xendit-webhook127.0.0.1'));
        for ($i = 0; $i < 60; $i++) {
            $this->postJson(route('xendit.webhook'), ['external_id' => 'PS-TEST'])
                ->assertForbidden();
        }
        $this->postJson(route('xendit.webhook'), ['external_id' => 'PS-TEST'])
            ->assertTooManyRequests();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($customer)
                ->post(route('checkout.store'), [])
                ->assertStatus(302);
        }
        $this->actingAs($customer)
            ->post(route('checkout.store'), [])
            ->assertTooManyRequests();
    }

    public function test_critical_admin_and_maintenance_actions_emit_structured_audit_logs(): void
    {
        config()->set('auth.admin_email_domain', 'tokoanda.com');
        config()->set('auth.admin_email', 'owner@tokoanda.com');
        config()->set('auth.admin_password', 'temporary-test-pass');
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        $admin = User::where('email', 'owner@tokoanda.com')->firstOrFail();
        $admin->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $product = Product::where('slug', 'print-warna')->firstOrFail();
        $branch = Branch::firstOrFail();

        $path = 'design-files/orders/PS-AUDIT-01/file.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test');

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'PS-AUDIT-01',
            'status' => Order::STATUS_QUEUED,
            'delivery_method' => Order::DELIVERY_PICKUP,
            'branch_id' => $branch->id,
            'branch_snapshot' => $branch->name,
            'recipient_name' => 'Pelanggan Audit',
            'recipient_phone' => '081234567890',
            'subtotal_amount' => 20000,
            'shipping_cost' => 0,
            'total_amount' => 20000,
            'payment_status' => Order::PAYMENT_UNPAID,
            'payment_method' => Order::PAYMENT_METHOD_CASH,
            'amount_paid' => 0,
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'pricing_type' => $product->pricing_type,
            'unit_label' => $product->unit_label,
            'qty' => 10,
            'unit_price' => 2000,
            'finishing_total' => 0,
            'subtotal' => 20000,
            'design_file_path' => $path,
            'design_file_name' => 'file.pdf',
            'design_file_mime' => 'application/pdf',
            'file_review_status' => 'approved',
        ]);

        Log::spy();

        $this->actingAs($admin)->post(route('admin.orders.cash', $order), [
            'jenis' => 'lunas',
        ])->assertRedirect();

        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => Order::STATUS_COMPLETED,
        ])->assertRedirect();

        DB::table('orders')->where('id', $order->id)->update(['updated_at' => now()->subDays(45)]);

        $this->artisan('orders:prune-design-files', ['--days' => 30])->assertExitCode(0);

        Log::shouldHaveReceived('log')->with(
            'info',
            'audit.payment.recorded',
            \Mockery::on(fn (array $ctx): bool => ($ctx['order_number'] ?? null) === 'PS-AUDIT-01' && ($ctx['amount'] ?? null) === 20000),
        )->once();

        Log::shouldHaveReceived('log')->with(
            'info',
            'audit.order.status_updated',
            \Mockery::on(fn (array $ctx): bool => ($ctx['order_number'] ?? null) === 'PS-AUDIT-01' && ($ctx['to_status'] ?? null) === Order::STATUS_COMPLETED),
        )->once();

        Log::shouldHaveReceived('log')->with(
            'info',
            'audit.ops.design_files_pruned',
            \Mockery::on(fn (array $ctx): bool => ($ctx['deleted_files'] ?? null) === 1 && ($ctx['updated_items'] ?? null) === 1),
        )->once();
    }
}
