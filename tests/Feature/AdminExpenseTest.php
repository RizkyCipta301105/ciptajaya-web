<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.admin_email_domain', 'tokoanda.com');
        $this->admin = User::factory()->admin()->create();

        // "Sekarang" = Kamis 10 Des 2026, 14.00 WIB
        $this->travelTo(Carbon::create(2026, 12, 10, 14, 0, 0, 'Asia/Jakarta'));
    }

    public function test_guest_and_customer_cannot_manage_expenses(): void
    {
        $this->get(route('admin.expenses.index'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $this->actingAs($customer)->get(route('admin.expenses.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.expenses.store'), $this->validPayload())->assertForbidden();
        $this->assertSame(0, Expense::count());
    }

    public function test_empty_list_explains_how_to_start(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.expenses.index'))
            ->assertOk()
            ->assertSee('Belum ada pengeluaran yang dicatat.')
            ->assertSee('Catat pengeluaran pertama')
            ->assertSee('href="'.route('admin.expenses.create').'"', false);
    }

    public function test_seeders_do_not_create_expenses(): void
    {
        $this->seed();

        $this->assertSame(0, Expense::count());
    }

    public function test_admin_can_record_expense_with_thousand_separators(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.expenses.store'), $this->validPayload(['amount' => 'Rp 150.000', 'notes' => '  Kertas HVS A4 5 rim  ']))
            ->assertRedirect(route('admin.expenses.index'))
            ->assertSessionHas('success');

        $expense = Expense::sole();
        $this->assertSame(150000, $expense->amount);
        $this->assertSame('2026-12-09', $expense->spent_on->toDateString());
        $this->assertSame(Expense::CATEGORY_MATERIAL, $expense->category);
        $this->assertSame('Kertas HVS A4 5 rim', $expense->notes);
        $this->assertSame($this->admin->id, $expense->created_by);

        $this->get(route('admin.expenses.index'))
            ->assertOk()
            ->assertSee('Rp 150.000')
            ->assertSee('Kertas HVS A4 5 rim')
            ->assertDontSee('Belum ada pengeluaran yang dicatat.');
    }

    public function test_expense_input_is_validated(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.expenses.store'), $this->validPayload(['spent_on' => '2026-12-11']))
            ->assertSessionHasErrors(['spent_on' => 'Tanggal tidak boleh di masa depan.']);

        $this->post(route('admin.expenses.store'), $this->validPayload(['category' => 'gaji']))
            ->assertSessionHasErrors('category');

        $this->post(route('admin.expenses.store'), $this->validPayload(['amount' => '0']))
            ->assertSessionHasErrors('amount');

        $this->post(route('admin.expenses.store'), $this->validPayload(['amount' => '12,5']))
            ->assertSessionHasErrors('amount');

        $this->post(route('admin.expenses.store'), $this->validPayload(['category' => Expense::CATEGORY_OTHER, 'notes' => '']))
            ->assertSessionHasErrors(['notes' => 'Untuk kategori Lainnya, tulis catatan supaya jelas untuk apa.']);

        $this->post(route('admin.expenses.store'), ['spent_on' => '', 'category' => '', 'amount' => ''])
            ->assertSessionHasErrors(['spent_on', 'category', 'amount']);

        $this->assertSame(0, Expense::count());
    }

    public function test_validation_errors_are_shown_next_to_fields(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.expenses.create'))
            ->followingRedirects()
            ->post(route('admin.expenses.store'), $this->validPayload(['amount' => '']))
            ->assertOk()
            ->assertSee('<p id="amount-error"', false)
            ->assertSee('Isi jumlah pengeluaran.')
            ->assertSee('Pengeluaran belum tersimpan.')
            ->assertDontSee('Terjadi kesalahan validasi');
    }

    public function test_admin_can_edit_and_delete_expense(): void
    {
        $expense = Expense::factory()->create([
            'spent_on' => '2026-12-01',
            'category' => Expense::CATEGORY_ELECTRICITY,
            'amount' => 300000,
        ]);
        $this->actingAs($this->admin);

        $this->get(route('admin.expenses.edit', $expense))
            ->assertOk()
            ->assertSee('value="300000"', false);

        $this->put(route('admin.expenses.update', $expense), $this->validPayload([
            'spent_on' => '2026-12-02',
            'category' => Expense::CATEGORY_MAINTENANCE,
            'amount' => '275.000',
            'notes' => 'Servis mesin fotokopi',
        ]))->assertRedirect(route('admin.expenses.index'));

        $expense->refresh();
        $this->assertSame('2026-12-02', $expense->spent_on->toDateString());
        $this->assertSame(Expense::CATEGORY_MAINTENANCE, $expense->category);
        $this->assertSame(275000, $expense->amount);

        $this->delete(route('admin.expenses.destroy', $expense))
            ->assertRedirect(route('admin.expenses.index'));
        $this->assertModelMissing($expense);
    }

    public function test_report_subtracts_expenses_in_the_same_period(): void
    {
        $this->paidOrder('PS-A', '2026-12-10 09:00', 500000);
        $this->paidOrder('PS-B', '2026-12-03 09:00', 200000);

        Expense::factory()->create(['spent_on' => '2026-12-10', 'category' => Expense::CATEGORY_MATERIAL, 'amount' => 150000]);
        Expense::factory()->create(['spent_on' => '2026-12-04', 'category' => Expense::CATEGORY_BANNER_PARTNER, 'amount' => 100000]);
        Expense::factory()->create(['spent_on' => '2026-12-01', 'category' => Expense::CATEGORY_ELECTRICITY, 'amount' => 80000]);
        // Bulan lalu, tidak boleh masuk.
        Expense::factory()->create(['spent_on' => '2026-11-30', 'category' => Expense::CATEGORY_ELECTRICITY, 'amount' => 999000]);

        $this->actingAs($this->admin);

        // Bulan ini: omzet 700.000 - pengeluaran 330.000.
        $this->get(route('admin.reports.index', ['periode' => 'bulan-ini']))
            ->assertOk()
            ->assertViewHas('grossProfit', 370000)
            ->assertViewHas('expenses', fn (array $expenses): bool => $expenses['total'] === 330000
                && $expenses['count'] === 3
                && $expenses['by_category']->pluck('label')->all() === ['Bahan', 'Mitra spanduk', 'Listrik'])
            ->assertSee('Pengeluaran dan laba kotor')
            ->assertSee('Rp 330.000')
            ->assertSee('Rp 370.000');

        // 7 hari (4 sampai 10 Des): omzet 500.000 - pengeluaran 250.000.
        $this->get(route('admin.reports.index', ['periode' => '7-hari']))
            ->assertViewHas('grossProfit', 250000);

        // Hari ini: omzet 500.000 - pengeluaran 150.000.
        $this->get(route('admin.reports.index', ['periode' => 'hari-ini']))
            ->assertViewHas('grossProfit', 350000);
    }

    public function test_report_shows_negative_profit_and_expenses_without_sales(): void
    {
        Expense::factory()->create(['spent_on' => '2026-12-05', 'category' => Expense::CATEGORY_MATERIAL, 'amount' => 120000]);

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', ['periode' => 'bulan-ini']))
            ->assertOk()
            ->assertSee('Belum ada pesanan yang lunas.')
            ->assertViewHas('grossProfit', -120000)
            ->assertSee('-Rp 120.000')
            ->assertSee('Pengeluaran periode ini lebih besar dari omzet.');
    }

    public function test_report_explains_when_no_expense_is_recorded(): void
    {
        $this->paidOrder('PS-A', '2026-12-10 09:00', 500000);

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertViewHas('grossProfit', 500000)
            ->assertSee('Belum ada pengeluaran yang dicatat untuk periode ini');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'spent_on' => '2026-12-09',
            'category' => Expense::CATEGORY_MATERIAL,
            'amount' => '150000',
            'notes' => 'Kertas HVS',
        ], $overrides);
    }

    private function paidOrder(string $number, string $paidAtWib, int $total): Order
    {
        $paidAt = Carbon::parse($paidAtWib, 'Asia/Jakarta')->utc();

        return Order::create([
            'user_id' => $this->admin->id,
            'order_number' => $number,
            'status' => Order::STATUS_PROCESSING,
            'delivery_method' => Order::DELIVERY_PICKUP,
            'recipient_name' => 'Pelanggan '.$number,
            'recipient_phone' => '081200000000',
            'subtotal_amount' => $total,
            'total_amount' => $total,
            'payment_status' => Order::PAYMENT_PAID,
            'paid_at' => $paidAt,
        ]);
    }
}
