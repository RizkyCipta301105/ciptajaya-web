<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_page_explains_and_offers_next_steps_in_indonesian(): void
    {
        $this->get('/p/produk-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman ini tidak ditemukan.')
            ->assertSee('href="'.url('/katalog').'"', false)
            ->assertSee('https://wa.me/6289699982010', false);
    }

    public function test_customer_opening_admin_gets_indonesian_forbidden_page(): void
    {
        config()->set('auth.admin_email_domain', 'tokoanda.com');
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Kamu tidak punya akses ke halaman ini.');
    }

    public function test_server_error_page_renders_without_database_or_vite(): void
    {
        $this->view('errors.500')
            ->assertSee('Ada gangguan di server kami.')
            ->assertSee('Muat ulang')
            ->assertDontSee('/build/assets/', false);
    }
}
