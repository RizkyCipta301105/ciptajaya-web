<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Branch;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingAndBranchSeeder extends Seeder
{
    /**
     * Data toko mengikuti listing Google Maps "CIPTA JAYA PRINTING" (Pekarungan, Sukodono).
     * Kolom yang belum punya data asli (email, sosial media) sengaja dikosongkan.
     */
    public function run(): void
    {
        $address = 'Pekorungan, Pekarungan, Kec. Sukodono, Kab. Sidoarjo, Jawa Timur 61258';
        $hours = 'Setiap hari, 07.00–22.00 WIB';

        $settings = [
            ['key' => 'site_name', 'value' => 'Cipta Jaya Printing', 'group' => 'general'],
            ['key' => 'site_logo', 'value' => null, 'group' => 'general'],
            ['key' => 'tagline', 'value' => 'Print, fotokopi, spanduk, dan ATK di Sukodono', 'group' => 'general'],
            ['key' => 'announcement', 'value' => 'Print dan fotokopi bisa ditunggu di toko', 'group' => 'general'],
            ['key' => 'store_address', 'value' => $address, 'group' => 'contact'],
            ['key' => 'operational_hours', 'value' => $hours, 'group' => 'contact'],
            ['key' => 'support_email', 'value' => null, 'group' => 'contact'],
            ['key' => 'support_phone', 'value' => '0896-9998-2010', 'group' => 'contact'],
            ['key' => 'instagram_url', 'value' => null, 'group' => 'social'],
            ['key' => 'facebook_url', 'value' => null, 'group' => 'social'],
            ['key' => 'tiktok_url', 'value' => null, 'group' => 'social'],
            ['key' => 'footer_about', 'value' => 'Toko print, fotokopi, dan alat tulis di Pekarungan, Sukodono. Spanduk dan banner dikerjakan bersama mitra percetakan.', 'group' => 'footer'],
            ['key' => 'payment_methods', 'value' => 'Tunai saat ambil di toko,QRIS,Virtual Account,E-Wallet', 'group' => 'footer'],
            // Toko tidak mengantar (keterangan Cipta, 8 Des 2026).
            ['key' => 'shipping_couriers', 'value' => 'Semua pesanan diambil di toko', 'group' => 'footer'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        $branches = [
            [
                'name' => 'Cipta Jaya Printing',
                'slug' => 'pekarungan-sukodono',
                'city' => 'Sukodono',
                'address' => $address,
                'phone' => '0896-9998-2010',
                'whatsapp' => '6289699982010',
                'operational_hours' => $hours,
                'google_maps_url' => 'https://www.google.com/maps/search/?api=1&query=CIPTA+JAYA+PRINTING&query_place_id=ChIJr7Jl3Ezi1y0R_4bpIoCCoHs',
                'is_main' => true,
                'sort_order' => 1,
                'is_active' => true,
            ],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(['slug' => $branch['slug']], $branch);
        }

        // Cabang contoh dari versi lama dinonaktifkan, bukan dihapus, supaya pesanan lama tetap punya relasi.
        Branch::whereNotIn('slug', array_column($branches, 'slug'))->update(['is_active' => false]);

        $banners = [
            [
                'position' => Banner::POSITION_HERO,
                'title' => 'Print warna Rp2.000, hitam putih Rp1.000 per lembar',
                'subtitle' => 'Kirim file lewat WhatsApp atau unggah saat pesan. Print dan fotokopi bisa ditunggu di toko.',
                'badge_text' => 'Bisa ditunggu',
                'image_path' => 'https://images.unsplash.com/photo-1710857679450-ecd7945dd4bd?w=1000&h=700&fit=crop&q=70&auto=format',
                'cta_text' => 'Lihat harga print',
                'cta_url' => '/k/print-fotokopi',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'position' => Banner::POSITION_HERO,
                'title' => 'Spanduk dan banner untuk acara atau usaha',
                'subtitle' => 'Rp18.000 per m². Dikerjakan bersama mitra percetakan, biasanya beberapa hari, dengan DP 50% sebelum dikerjakan.',
                'badge_text' => 'Lewat mitra',
                'image_path' => 'https://images.unsplash.com/photo-1693031630369-bd429a57f115?w=1000&h=700&fit=crop&q=70&auto=format',
                'cta_text' => 'Hitung harga spanduk',
                'cta_url' => '/k/banner-spanduk',
                'sort_order' => 2,
                'is_active' => true,
            ],
        ];

        foreach ($banners as $banner) {
            Banner::updateOrCreate(
                ['position' => $banner['position'], 'sort_order' => $banner['sort_order']],
                $banner
            );
        }

        // Banner promo lama berisi klaim yang belum dicek ke toko, jadi dimatikan.
        Banner::where('position', Banner::POSITION_PROMO)->update(['is_active' => false]);
        Banner::where('position', Banner::POSITION_HERO)->where('sort_order', '>', count($banners))->update(['is_active' => false]);
    }
}
