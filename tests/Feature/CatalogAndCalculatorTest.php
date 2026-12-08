<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogAndCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_expected_counts_and_single_admin(): void
    {
        config()->set('auth.admin_email_domain', 'tokoanda.com');
        config()->set('auth.admin_email', 'owner@tokoanda.com');
        config()->set('auth.admin_password', 'temporary-test-pass');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Category::count());
        // 12 produk cetak + 12 barang ATK.
        $this->assertSame(24, Product::count());
        $this->assertSame(20, Product::where('pricing_type', Product::PRICING_SATUAN)->count());
        $this->assertSame(4, Product::where('pricing_type', Product::PRICING_METERAN)->count());
        $this->assertSame(2, Banner::where('position', Banner::POSITION_HERO)->count());
        $this->assertSame(0, Banner::where('position', Banner::POSITION_PROMO)->count());
        $this->assertSame(1, Branch::count());
        $this->assertSame(1, User::where('role', User::ROLE_ADMIN)->count());
    }

    public function test_homepage_renders_seeded_banners_categories_products_and_branches(): void
    {
        config()->set('auth.admin_email_domain', 'tokoanda.com');
        config()->set('auth.admin_email', 'owner@tokoanda.com');
        config()->set('auth.admin_password', 'temporary-test-pass');
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Print warna Rp2.000, hitam putih Rp1.000 per lembar');
        $response->assertSee('Banner &amp; Spanduk', false);
        $response->assertSee('Stiker A3+ Bontak / Vinyl / Transparan');
        $response->assertSee('Cipta Jaya Printing');
        $response->assertSee('https://wa.me/6289699982010', false);
    }

    public function test_category_page_filters_and_sorts_products_using_form_request(): void
    {
        config()->set('auth.admin_email_domain', 'tokoanda.com');
        config()->set('auth.admin_email', 'owner@tokoanda.com');
        config()->set('auth.admin_password', 'temporary-test-pass');
        $this->seed(DatabaseSeeder::class);

        $category = Category::where('slug', 'banner-spanduk')->firstOrFail();

        // Filter meteran only inside Banner & Spanduk
        $meteranRes = $this->get("/k/{$category->slug}?type=meteran&sort=harga_asc");
        $meteranRes->assertOk();
        $meteranRes->assertSee('Spanduk Flexi China 280gr');
        $meteranRes->assertDontSee('Roll Up Banner 60×160cm Albatros');

        // Sort price descending on full catalog (page 1 top items)
        $sortedDescRes = $this->get('/katalog?sort=harga_desc');
        $sortedDescRes->assertOk();
        $sortedDescRes->assertSeeInOrder([
            'Roll Up Banner 60×160cm Albatros',
            'Brosur A4 Art Paper 150gr (Paket 100 lbr)',
        ]);

        // Sort price ascending on full catalog (page 1 cheapest items)
        $sortedAscRes = $this->get('/katalog?sort=harga_asc');
        $sortedAscRes->assertOk();
        $sortedAscRes->assertSeeInOrder([
            'Print Hitam Putih',
            'Amplop Coklat Folio',
            'Pulpen Standar',
        ]);

        // Invalid sort value rejected via CatalogFilterRequest
        $invalidRes = $this->get("/k/{$category->slug}?sort=invalid_sort");
        $invalidRes->assertSessionHasErrors('sort');
    }

    public function test_product_detail_renders_calculator_data_and_blocks_inactive_products(): void
    {
        config()->set('auth.admin_email_domain', 'tokoanda.com');
        config()->set('auth.admin_email', 'owner@tokoanda.com');
        config()->set('auth.admin_password', 'temporary-test-pass');
        $this->seed(DatabaseSeeder::class);

        $meteran = Product::where('slug', 'spanduk-flexi-china-280gr')->firstOrFail();
        $satuan = Product::where('slug', 'stiker-a3-bontak-vinyl-transparan')->firstOrFail();

        $meteranRes = $this->get("/p/{$meteran->slug}");
        $meteranRes->assertOk();
        $meteranRes->assertSee('Kalkulator Meteran');
        $meteranRes->assertSee('Panjang (meter)');
        $meteranRes->assertSee('Lebar (meter)');
        $meteranRes->assertSee('Flexi Korea 440 gsm (Premium)');

        $satuanRes = $this->get("/p/{$satuan->slug}");
        $satuanRes->assertOk();
        $satuanRes->assertSee('Kalkulator Satuan');
        $satuanRes->assertSee('Stiker Vinyl Putih Waterproof');
        $satuanRes->assertSee('Kiss Cut (Setengah Putus)');

        $inactive = Product::factory()->create(['is_active' => false]);
        $this->get("/p/{$inactive->slug}")->assertNotFound();
    }
}
