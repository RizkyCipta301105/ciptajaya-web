<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PruneDesignFilesCommandTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.admin_email_domain', 'tokoanda.com');
        config()->set('auth.admin_email', 'owner@tokoanda.com');
        config()->set('auth.admin_password', 'temporary-test-pass');
        $this->seed(DatabaseSeeder::class);

        Storage::fake('local');

        $this->admin = User::where('email', 'owner@tokoanda.com')->firstOrFail();
        $this->admin->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->product = Product::where('slug', 'print-warna')->firstOrFail();
    }

    public function test_prunes_old_completed_and_cancelled_design_files_and_keeps_active_or_recent_orders(): void
    {
        $oldCompleted = $this->createOrderWithDesignFile('PS-OLD-DONE', Order::STATUS_COMPLETED, 45);
        $oldCancelled = $this->createOrderWithDesignFile('PS-OLD-CANCEL', Order::STATUS_CANCELLED, 35);
        $recentCompleted = $this->createOrderWithDesignFile('PS-NEW-DONE', Order::STATUS_COMPLETED, 10);
        $oldActive = $this->createOrderWithDesignFile('PS-OLD-ACTIVE', Order::STATUS_PROCESSING, 60);

        $this->artisan('orders:prune-design-files', ['--days' => 30])
            ->expectsOutputToContain('2 file dihapus, 2 item diperbarui, 2 folder kosong dibersihkan.')
            ->assertExitCode(0);

        $this->assertFalse(Storage::disk('local')->exists('design-files/orders/PS-OLD-DONE/desain.pdf'));
        $this->assertFalse(Storage::disk('local')->directoryExists('design-files/orders/PS-OLD-DONE'));
        $this->assertFalse(Storage::disk('local')->exists('design-files/orders/PS-OLD-CANCEL/desain.pdf'));
        $this->assertFalse(Storage::disk('local')->directoryExists('design-files/orders/PS-OLD-CANCEL'));

        $this->assertTrue(Storage::disk('local')->exists('design-files/orders/PS-NEW-DONE/desain.pdf'));
        $this->assertTrue(Storage::disk('local')->exists('design-files/orders/PS-OLD-ACTIVE/desain.pdf'));

        $doneItem = $oldCompleted->items()->firstOrFail();
        $this->assertNull($doneItem->design_file_path);
        $this->assertSame('desain.pdf', $doneItem->design_file_name);
        $this->assertTrue($doneItem->isDesignFilePruned());
        $this->assertFalse($doneItem->isMissingDesignFile());

        $cancelItem = $oldCancelled->items()->firstOrFail();
        $this->assertNull($cancelItem->design_file_path);
        $this->assertSame('desain.pdf', $cancelItem->design_file_name);

        $this->assertNotNull($recentCompleted->items()->firstOrFail()->design_file_path);
        $this->assertNotNull($oldActive->items()->firstOrFail()->design_file_path);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $oldCompleted))
            ->assertOk()
            ->assertSee('File desain (desain.pdf) sudah dibersihkan otomatis.')
            ->assertDontSee('Belum ada file desain diunggah pelanggan');
    }

    public function test_dry_run_does_not_delete_files_or_update_database(): void
    {
        $oldCompleted = $this->createOrderWithDesignFile('PS-DRY-RUN', Order::STATUS_COMPLETED, 40);

        $this->artisan('orders:prune-design-files', ['--days' => 30, '--dry-run' => true])
            ->expectsOutputToContain('[dry-run] PS-DRY-RUN')
            ->expectsOutputToContain('[dry-run] Ditemukan 1 item')
            ->assertExitCode(0);

        $this->assertTrue(Storage::disk('local')->exists('design-files/orders/PS-DRY-RUN/desain.pdf'));
        $this->assertNotNull($oldCompleted->items()->firstOrFail()->design_file_path);
    }

    public function test_invalid_days_option_fails(): void
    {
        $this->artisan('orders:prune-design-files', ['--days' => 0])
            ->expectsOutputToContain('Nilai --days harus minimal 1 hari.')
            ->assertExitCode(1);
    }

    public function test_schedule_list_registers_backup_and_design_file_pruning(): void
    {
        $exitCode = Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('app:backup', $output);
        $this->assertStringContainsString('orders:prune-design-files --days=30', $output);
    }

    private function createOrderWithDesignFile(string $orderNumber, string $status, int $daysAgo): Order
    {
        $path = "design-files/orders/{$orderNumber}/desain.pdf";
        Storage::disk('local')->put($path, '%PDF-1.4 test');

        $order = Order::create([
            'user_id' => $this->customer->id,
            'order_number' => $orderNumber,
            'status' => $status,
            'delivery_method' => Order::DELIVERY_PICKUP,
            'branch_id' => Branch::first()?->id,
            'branch_snapshot' => 'Cipta Jaya Printing',
            'recipient_name' => 'Pelanggan '.$orderNumber,
            'recipient_phone' => '081234567890',
            'subtotal_amount' => 10000,
            'shipping_cost' => 0,
            'total_amount' => 10000,
            'payment_status' => Order::PAYMENT_PAID,
            'payment_method' => Order::PAYMENT_METHOD_CASH,
            'amount_paid' => 10000,
        ]);

        $order->items()->create([
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'product_sku' => $this->product->sku,
            'pricing_type' => $this->product->pricing_type,
            'unit_label' => $this->product->unit_label,
            'qty' => 5,
            'unit_price' => 2000,
            'finishing_total' => 0,
            'subtotal' => 10000,
            'design_file_path' => $path,
            'design_file_name' => 'desain.pdf',
            'design_file_mime' => 'application/pdf',
        ]);

        DB::table('orders')
            ->where('id', $order->id)
            ->update(['updated_at' => now()->subDays($daysAgo)]);

        return $order->fresh();
    }
}
