<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\FinishingOption;
use App\Models\PriceTier;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Subcategory;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Print & Fotokopi',
                'slug' => 'print-fotokopi',
                'icon' => 'document',
                'description' => 'Print dokumen warna atau hitam putih dan fotokopi per lembar. Bisa ditunggu di toko.',
                'sort_order' => 1,
                'subcategories' => [
                    ['name' => 'Print Dokumen', 'slug' => 'print-dokumen'],
                    ['name' => 'Fotokopi', 'slug' => 'fotokopi'],
                ],
            ],
            [
                'name' => 'Banner & Spanduk',
                'slug' => 'banner-spanduk',
                'icon' => 'flag',
                'description' => 'Spanduk, backdrop, dan roll banner. Dikerjakan bersama mitra percetakan, biasanya beberapa hari.',
                'sort_order' => 2,
                'subcategories' => [
                    ['name' => 'Spanduk & Backdrop Meteran', 'slug' => 'spanduk-backdrop-meteran'],
                    ['name' => 'Standing & Roll Banner', 'slug' => 'standing-roll-banner'],
                ],
            ],
            [
                'name' => 'Cetak Stiker & Label',
                'slug' => 'cetak-stiker-label',
                'icon' => 'tag',
                'description' => 'Stiker label kemasan, stiker vinyl tahan air, dan stiker kaca.',
                'sort_order' => 3,
                'subcategories' => [
                    ['name' => 'Stiker A3+ Lembaran', 'slug' => 'stiker-a3-lembaran'],
                    ['name' => 'Stiker Meteran & Kaca', 'slug' => 'stiker-meteran-kaca'],
                ],
            ],
            [
                'name' => 'Kartu Nama & Brosur',
                'slug' => 'kartu-nama-brosur',
                'icon' => 'id-card',
                'description' => 'Kartu nama, ID card, dan brosur untuk usaha.',
                'sort_order' => 4,
                'subcategories' => [
                    ['name' => 'Kartu Nama & ID Card', 'slug' => 'kartu-nama-id-card'],
                    ['name' => 'Brosur & Flyer Promosi', 'slug' => 'brosur-flyer-promosi'],
                ],
            ],
            [
                'name' => 'Alat Tulis (ATK)',
                'slug' => 'alat-tulis-atk',
                'icon' => 'pencil',
                'description' => 'Alat tulis kantor dan sekolah. Daftar barang dan harga belum dimasukkan, tanyakan stok lewat WhatsApp.',
                'sort_order' => 5,
                'subcategories' => [
                    ['name' => 'Alat Tulis Kantor & Sekolah', 'slug' => 'atk-kantor-sekolah'],
                ],
            ],
        ];

        $categoryMap = [];
        $subcategoryMap = [];

        foreach ($categories as $catData) {
            $subcategories = $catData['subcategories'];
            unset($catData['subcategories']);

            $category = Category::updateOrCreate(['slug' => $catData['slug']], $catData);
            $categoryMap[$catData['slug']] = $category;

            foreach ($subcategories as $idx => $subData) {
                $subcategory = Subcategory::updateOrCreate(
                    ['slug' => $subData['slug']],
                    [
                        'category_id' => $category->id,
                        'name' => $subData['name'],
                        'slug' => $subData['slug'],
                        'sort_order' => $idx + 1,
                        'is_active' => true,
                    ]
                );
                $subcategoryMap[$subData['slug']] = $subcategory;
            }
        }

        // Harga print & fotokopi dari pemilik toko. Harga spanduk, stiker, dan kartu nama masih estimasi tim, cek ulang ke toko.
        $products = [
            // --- 0. Print & Fotokopi (harga dari pemilik toko, per lembar) ---
            [
                'category' => 'print-fotokopi',
                'subcategory' => 'print-dokumen',
                'name' => 'Print Warna',
                'slug' => 'print-warna',
                'sku' => 'PRN-CLR',
                'short_description' => 'Print dokumen atau gambar berwarna, dihitung per lembar.',
                'description' => 'Kirim file lewat WhatsApp atau unggah saat pesan, lalu ambil di toko. Bisa ditunggu.',
                'file_guidelines' => 'Kirim file PDF, DOCX, JPG, atau PNG. Simpan dokumen sebagai PDF supaya tata letaknya tidak bergeser.',
                'pricing_type' => Product::PRICING_SATUAN,
                'unit_label' => 'lembar',
                'base_price' => 2000,
                'min_order' => 1,
                'lead_time_days' => 0,
                'thumbnail' => 'https://images.unsplash.com/photo-1780854352631-8bd370a2b03d?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => true,
                'sold_count' => 0,
                'variants' => [],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => null, 'unit_price' => 2000],
                ],
                'finishing' => [],
            ],
            [
                'category' => 'print-fotokopi',
                'subcategory' => 'print-dokumen',
                'name' => 'Print Hitam Putih',
                'slug' => 'print-hitam-putih',
                'sku' => 'PRN-BW',
                'short_description' => 'Print dokumen hitam putih, dihitung per lembar.',
                'description' => 'Cocok untuk tugas, makalah, dan berkas. Kirim file lewat WhatsApp atau unggah saat pesan. Bisa ditunggu.',
                'file_guidelines' => 'Kirim file PDF, DOCX, JPG, atau PNG. Simpan dokumen sebagai PDF supaya tata letaknya tidak bergeser.',
                'pricing_type' => Product::PRICING_SATUAN,
                'unit_label' => 'lembar',
                'base_price' => 1000,
                'min_order' => 1,
                'lead_time_days' => 0,
                'thumbnail' => 'https://images.unsplash.com/photo-1516409590654-e8d51fc2d25c?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => true,
                'sold_count' => 0,
                'variants' => [],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => null, 'unit_price' => 1000],
                ],
                'finishing' => [],
            ],
            [
                'category' => 'print-fotokopi',
                'subcategory' => 'fotokopi',
                'name' => 'Fotokopi',
                'slug' => 'fotokopi',
                'sku' => 'FTK',
                'short_description' => 'Fotokopi dokumen, dihitung per lembar.',
                'description' => 'Bawa berkas aslinya ke toko. Pesanan online dipakai untuk mencatat jumlah lembar sebelum datang.',
                'file_guidelines' => 'Fotokopi butuh berkas fisik. Bawa dokumen aslinya saat mengambil pesanan.',
                'pricing_type' => Product::PRICING_SATUAN,
                'unit_label' => 'lembar',
                'base_price' => 300,
                'min_order' => 1,
                'lead_time_days' => 0,
                'thumbnail' => 'https://images.unsplash.com/photo-1650094980833-7373de26feb6?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => true,
                'sold_count' => 0,
                'variants' => [],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => null, 'unit_price' => 300],
                ],
                'finishing' => [],
            ],
            // --- 1. Banner & Spanduk (2 meteran + 1 satuan) ---
            [
                'category' => 'banner-spanduk',
                'subcategory' => 'spanduk-backdrop-meteran',
                'name' => 'Spanduk Flexi China 280gr',
                'slug' => 'spanduk-flexi-china-280gr',
                'sku' => 'BNR-FLX-280',
                'short_description' => 'Spanduk outdoor ekonomis, warna cerah dan tahan cuaca.',
                'description' => 'Spanduk bahan Flexi 280 gsm cocok untuk promosi toko, spanduk event, dan iklan luar ruang dengan harga paling ekonomis. Dikerjakan bersama mitra percetakan; kalau file sudah final, kadang bisa jadi lebih cepat.',
                'pricing_type' => Product::PRICING_METERAN,
                'unit_label' => 'm²',
                'base_price' => 20000,
                'min_order' => 1,
                'min_width' => 0.5,
                'min_length' => 0.5,
                'min_area' => 1.0,
                'lead_time_days' => 3,
                'thumbnail' => 'https://images.unsplash.com/photo-1693031630369-bd429a57f115?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => true,
                'sold_count' => 0,
                'variants' => [
                    ['name' => 'Flexi China 280 gsm (Standar)', 'sku_suffix' => '280', 'price_delta' => 0, 'is_default' => true],
                    ['name' => 'Flexi China 340 gsm (Lebih Tebal)', 'sku_suffix' => '340', 'price_delta' => 6000],
                    ['name' => 'Flexi Korea 440 gsm (Premium)', 'sku_suffix' => '440', 'price_delta' => 18000],
                ],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 9, 'unit_price' => 20000],
                    ['min_qty' => 10, 'max_qty' => 49, 'unit_price' => 17500],
                    ['min_qty' => 50, 'max_qty' => null, 'unit_price' => 15000],
                ],
                'finishing' => [
                    ['group' => 'Finishing Tepi', 'name' => 'Mata Ayam (4 Sudut / Per Meter)', 'price_type' => 'flat', 'price' => 0, 'is_default' => true],
                    ['group' => 'Finishing Tepi', 'name' => 'Selongsong Bambu (Kiri & Kanan)', 'price_type' => 'per_unit', 'price' => 5000],
                    ['group' => 'Kecepatan Cetak', 'name' => 'Reguler', 'price_type' => 'flat', 'price' => 0, 'is_default' => true],
                    ['group' => 'Kecepatan Cetak', 'name' => 'Print UV High-Res (Tahan Lama)', 'price_type' => 'per_area', 'price' => 15000],
                ],
            ],
            [
                'category' => 'banner-spanduk',
                'subcategory' => 'spanduk-backdrop-meteran',
                'name' => 'Backdrop Panggung Flexi Korea 440gr',
                'slug' => 'backdrop-panggung-flexi-korea-440gr',
                'sku' => 'BNR-BKP-440',
                'short_description' => 'Backdrop matte anti-pantul cahaya lampu kamera untuk panggung dan seminar.',
                'description' => 'Bahan Flexi Korea 440 gsm tebal bertekstur doff yang mengurangi pantulan flash kamera, ideal untuk photobooth dan backdrop event. Dikerjakan bersama mitra percetakan; kalau file sudah final, kadang bisa jadi lebih cepat.',
                'pricing_type' => Product::PRICING_METERAN,
                'unit_label' => 'm²',
                'base_price' => 38000,
                'min_order' => 1,
                'min_width' => 1.0,
                'min_length' => 1.0,
                'min_area' => 2.0,
                'lead_time_days' => 3,
                'thumbnail' => 'https://images.unsplash.com/photo-1770017863955-56a1501a3c93?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => true,
                'sold_count' => 0,
                'variants' => [
                    ['name' => 'Korea 440 gsm Matte (Doff)', 'sku_suffix' => 'MAT', 'price_delta' => 0, 'is_default' => true],
                    ['name' => 'Korea 440 gsm Blackback (Anti Tembus)', 'sku_suffix' => 'BLK', 'price_delta' => 10000],
                ],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 9, 'unit_price' => 38000],
                    ['min_qty' => 10, 'max_qty' => 29, 'unit_price' => 34000],
                    ['min_qty' => 30, 'max_qty' => null, 'unit_price' => 30000],
                ],
                'finishing' => [
                    ['group' => 'Finishing Tepi', 'name' => 'Lipat Pas + Mata Ayam Keliling', 'price_type' => 'flat', 'price' => 0, 'is_default' => true],
                    ['group' => 'Finishing Tepi', 'name' => 'Tanpa Finishing (Potong Pas)', 'price_type' => 'flat', 'price' => 0],
                    ['group' => 'Tambahan', 'name' => 'Tanpa Tambahan', 'price_type' => 'flat', 'price' => 0, 'is_default' => true],
                    ['group' => 'Tambahan', 'name' => 'Jasa Sambung & Lem Kuat', 'price_type' => 'per_unit', 'price' => 15000],
                ],
            ],
            [
                'category' => 'banner-spanduk',
                'subcategory' => 'standing-roll-banner',
                'name' => 'Roll Up Banner 60×160cm Albatros',
                'slug' => 'roll-up-banner-60x160cm-albatros',
                'sku' => 'BNR-RUL-60160',
                'short_description' => 'Paket cetak + tiang aluminium roll-up praktis lengkap dengan tas kanvas.',
                'description' => 'Standing Roll Up Banner ukuran 60×160 cm cetak bahan Albatros halus plus rangka aluminium kokoh siap pakai. Dikerjakan bersama mitra percetakan; kalau file sudah final, kadang bisa jadi lebih cepat.',
                'pricing_type' => Product::PRICING_SATUAN,
                'unit_label' => 'set',
                'base_price' => 165000,
                'min_order' => 1,
                'lead_time_days' => 3,
                'thumbnail' => 'https://images.unsplash.com/photo-1758708536058-142d64336046?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => true,
                'sold_count' => 0,
                'variants' => [
                    ['name' => 'Albatros + Stand Aluminium', 'sku_suffix' => 'ALB', 'price_delta' => 0, 'is_default' => true],
                    ['name' => 'Luster + Stand Aluminium', 'sku_suffix' => 'LST', 'price_delta' => 25000],
                    ['name' => 'Cetak Refill Saja (Tanpa Stand)', 'sku_suffix' => 'RFL', 'price_delta' => -65000],
                ],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 4, 'unit_price' => 165000],
                    ['min_qty' => 5, 'max_qty' => 19, 'unit_price' => 150000],
                    ['min_qty' => 20, 'max_qty' => null, 'unit_price' => 135000],
                ],
                'finishing' => [
                    ['group' => 'Laminasi', 'name' => 'Tanpa Laminasi', 'price_type' => 'per_unit', 'price' => 0, 'is_default' => true],
                    ['group' => 'Laminasi', 'name' => 'Laminasi Doff Anti Gores', 'price_type' => 'per_unit', 'price' => 20000],
                    ['group' => 'Laminasi', 'name' => 'Laminasi Glossy', 'price_type' => 'per_unit', 'price' => 20000],
                ],
            ],

            // --- 2. Cetak Stiker & Label (1 satuan + 2 meteran) ---
            [
                'category' => 'cetak-stiker-label',
                'subcategory' => 'stiker-a3-lembaran',
                'name' => 'Stiker A3+ Bontak / Vinyl / Transparan',
                'slug' => 'stiker-a3-bontak-vinyl-transparan',
                'sku' => 'STK-A3-01',
                'short_description' => 'Stiker label kemasan area cetak 31×47 cm, opsi kisscut & die-cut.',
                'description' => 'Cetak stiker A3+ resolusi tinggi untuk label makanan, minuman, kosmetik, dan segel kemasan UMKM.',
                'pricing_type' => Product::PRICING_SATUAN,
                'unit_label' => 'lembar A3+',
                'base_price' => 6000,
                'min_order' => 1,
                'lead_time_days' => 1,
                'thumbnail' => 'https://images.unsplash.com/photo-1621252756235-7f37e5e5125e?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => true,
                'sold_count' => 0,
                'variants' => [
                    ['name' => 'Stiker Chromo / Bontak', 'sku_suffix' => 'CRM', 'price_delta' => 0, 'is_default' => true],
                    ['name' => 'Stiker Vinyl Putih Waterproof', 'sku_suffix' => 'VNL', 'price_delta' => 3500],
                    ['name' => 'Stiker Vinyl Transparan', 'sku_suffix' => 'TRS', 'price_delta' => 4500],
                ],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 9, 'unit_price' => 6000],
                    ['min_qty' => 10, 'max_qty' => 99, 'unit_price' => 4800],
                    ['min_qty' => 100, 'max_qty' => null, 'unit_price' => 4000],
                ],
                'finishing' => [
                    ['group' => 'Laminasi', 'name' => 'Tanpa Laminasi', 'price_type' => 'per_unit', 'price' => 0, 'is_default' => true],
                    ['group' => 'Laminasi', 'name' => 'Laminasi Glossy', 'price_type' => 'per_unit', 'price' => 2500],
                    ['group' => 'Laminasi', 'name' => 'Laminasi Doff', 'price_type' => 'per_unit', 'price' => 2500],
                    ['group' => 'Potong Pola', 'name' => 'Tanpa Potong (Lembaran Utuh)', 'price_type' => 'per_unit', 'price' => 0, 'is_default' => true],
                    ['group' => 'Potong Pola', 'name' => 'Kiss Cut (Setengah Putus)', 'price_type' => 'per_unit', 'price' => 3000],
                    ['group' => 'Potong Pola', 'name' => 'Die Cut (Putus Sesuai Pola)', 'price_type' => 'per_unit', 'price' => 4500],
                ],
            ],
            [
                'category' => 'cetak-stiker-label',
                'subcategory' => 'stiker-meteran-kaca',
                'name' => 'Stiker Vinyl Outdoor Meteran',
                'slug' => 'stiker-vinyl-outdoor-meteran',
                'sku' => 'STK-MTR-VNL',
                'short_description' => 'Stiker vinyl tahan air & matahari untuk branding kaca, gerobak, dan mobil.',
                'description' => 'Cetak stiker vinyl meteran lebar hingga 150 cm dengan tinta ecosolvent/UV tahan air dan pudar.',
                'pricing_type' => Product::PRICING_METERAN,
                'unit_label' => 'm²',
                'base_price' => 65000,
                'min_order' => 1,
                'min_width' => 0.5,
                'min_length' => 0.5,
                'min_area' => 1.0,
                'lead_time_days' => 2,
                'thumbnail' => 'https://images.unsplash.com/photo-1621252756235-7f37e5e5125e?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => false,
                'sold_count' => 0,
                'variants' => [
                    ['name' => 'Vinyl Glossy Ritrama', 'sku_suffix' => 'RTG', 'price_delta' => 0, 'is_default' => true],
                    ['name' => 'Vinyl Matte / Doff Ritrama', 'sku_suffix' => 'RTM', 'price_delta' => 5000],
                    ['name' => 'Vinyl Transparan Meteran', 'sku_suffix' => 'VTR', 'price_delta' => 10000],
                ],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 9, 'unit_price' => 65000],
                    ['min_qty' => 10, 'max_qty' => 24, 'unit_price' => 58000],
                    ['min_qty' => 25, 'max_qty' => null, 'unit_price' => 50000],
                ],
                'finishing' => [
                    ['group' => 'Laminasi', 'name' => 'Tanpa Laminasi', 'price_type' => 'per_area', 'price' => 0, 'is_default' => true],
                    ['group' => 'Laminasi', 'name' => 'Laminasi Dingin Doff/Glossy', 'price_type' => 'per_area', 'price' => 20000],
                    ['group' => 'Potong', 'name' => 'Potong Kotak Pas', 'price_type' => 'flat', 'price' => 0, 'is_default' => true],
                    ['group' => 'Potong', 'name' => 'Contour Cutting Pola', 'price_type' => 'per_area', 'price' => 25000],
                ],
            ],
            [
                'category' => 'cetak-stiker-label',
                'subcategory' => 'stiker-meteran-kaca',
                'name' => 'Stiker One Way Vision Kaca',
                'slug' => 'stiker-one-way-vision-kaca',
                'sku' => 'STK-MTR-OWV',
                'short_description' => 'Stiker berlubang untuk kaca ruko & kantor, tembus pandang dari dalam.',
                'description' => 'One Way Vision untuk etalase toko dan kaca mobil agar promosi terlihat jelas dari luar namun tetap terang dari dalam.',
                'pricing_type' => Product::PRICING_METERAN,
                'unit_label' => 'm²',
                'base_price' => 75000,
                'min_order' => 1,
                'min_width' => 0.5,
                'min_length' => 0.5,
                'min_area' => 1.0,
                'lead_time_days' => 2,
                'thumbnail' => 'https://images.unsplash.com/photo-1621252756235-7f37e5e5125e?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => false,
                'sold_count' => 0,
                'variants' => [
                    ['name' => 'One Way Vision Standar', 'sku_suffix' => 'STD', 'price_delta' => 0, 'is_default' => true],
                    ['name' => 'One Way Vision UV Print', 'sku_suffix' => 'UVP', 'price_delta' => 20000],
                ],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 9, 'unit_price' => 75000],
                    ['min_qty' => 10, 'max_qty' => 24, 'unit_price' => 68000],
                    ['min_qty' => 25, 'max_qty' => null, 'unit_price' => 62000],
                ],
                'finishing' => [
                    ['group' => 'Finishing', 'name' => 'Potong Sesuai Ukuran', 'price_type' => 'flat', 'price' => 0, 'is_default' => true],
                    ['group' => 'Finishing', 'name' => 'Lebihan 2cm untuk Pemasangan', 'price_type' => 'flat', 'price' => 0],
                ],
            ],

            // --- 3. Kartu Nama & Brosur (3 satuan) ---
            [
                'category' => 'kartu-nama-brosur',
                'subcategory' => 'kartu-nama-id-card',
                'name' => 'Kartu Nama Art Carton 260gr (100 pcs/box)',
                'slug' => 'kartu-nama-art-carton-260gr',
                'sku' => 'KNM-AC260',
                'short_description' => '1 box isi 100 kartu nama ukuran 9×5.5 cm lengkap kotak plastik.',
                'description' => 'Kartu nama profesional dicetak tajam 1 atau 2 sisi di atas kertas Art Carton 260 gsm atau BW Import.',
                'pricing_type' => Product::PRICING_SATUAN,
                'unit_label' => 'box',
                'base_price' => 35000,
                'min_order' => 1,
                'lead_time_days' => 1,
                'thumbnail' => 'https://images.unsplash.com/photo-1513710281312-7a43f9cdbfcc?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => true,
                'sold_count' => 0,
                'variants' => [
                    ['name' => 'Art Carton 260gr (1 Sisi)', 'sku_suffix' => '1S', 'price_delta' => 0, 'is_default' => true],
                    ['name' => 'Art Carton 260gr (2 Sisi)', 'sku_suffix' => '2S', 'price_delta' => 12000],
                    ['name' => 'BW Blues White 250gr (2 Sisi)', 'sku_suffix' => 'BW2S', 'price_delta' => 18000],
                ],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 4, 'unit_price' => 35000],
                    ['min_qty' => 5, 'max_qty' => 19, 'unit_price' => 28000],
                    ['min_qty' => 20, 'max_qty' => null, 'unit_price' => 22000],
                ],
                'finishing' => [
                    ['group' => 'Laminasi', 'name' => 'Tanpa Laminasi', 'price_type' => 'per_unit', 'price' => 0, 'is_default' => true],
                    ['group' => 'Laminasi', 'name' => 'Laminasi Doff 2 Sisi', 'price_type' => 'per_unit', 'price' => 15000],
                    ['group' => 'Sudut', 'name' => 'Sudut Lancip Standar', 'price_type' => 'per_unit', 'price' => 0, 'is_default' => true],
                    ['group' => 'Sudut', 'name' => 'Potong Round Corner', 'price_type' => 'per_unit', 'price' => 10000],
                ],
            ],
            [
                'category' => 'kartu-nama-brosur',
                'subcategory' => 'kartu-nama-id-card',
                'name' => 'ID Card PVC Instan Tebal 0.76mm',
                'slug' => 'id-card-pvc-instan',
                'sku' => 'KNM-IDC-PVC',
                'short_description' => 'Kartu karyawan, member, atau panitia bahan PVC sekeras kartu ATM.',
                'description' => 'ID Card PVC cetak dua sisi warna tajam tahan pudar, ukuran 8.6×5.4 cm, opsional lubang tali lanyard.',
                'pricing_type' => Product::PRICING_SATUAN,
                'unit_label' => 'pcs',
                'base_price' => 7500,
                'min_order' => 5,
                'lead_time_days' => 2,
                'thumbnail' => 'https://images.unsplash.com/photo-1513710281312-7a43f9cdbfcc?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => false,
                'sold_count' => 0,
                'variants' => [
                    ['name' => 'PVC Standar 0.76mm', 'sku_suffix' => 'STD', 'price_delta' => 0, 'is_default' => true],
                    ['name' => 'PVC RFID Proximity 125KHz', 'sku_suffix' => 'RFID', 'price_delta' => 7500],
                ],
                'tiers' => [
                    ['min_qty' => 5, 'max_qty' => 24, 'unit_price' => 7500],
                    ['min_qty' => 25, 'max_qty' => 99, 'unit_price' => 6000],
                    ['min_qty' => 100, 'max_qty' => null, 'unit_price' => 4500],
                ],
                'finishing' => [
                    ['group' => 'Pelubangan', 'name' => 'Tanpa Lubang', 'price_type' => 'per_unit', 'price' => 0, 'is_default' => true],
                    ['group' => 'Pelubangan', 'name' => 'Lubang Oval + Yoyo/Holder', 'price_type' => 'per_unit', 'price' => 3500],
                ],
            ],
            [
                'category' => 'kartu-nama-brosur',
                'subcategory' => 'brosur-flyer-promosi',
                'name' => 'Brosur A4 Art Paper 150gr (Paket 100 lbr)',
                'slug' => 'brosur-a4-art-paper-150gr',
                'sku' => 'BRS-A4-150',
                'short_description' => 'Paket 100 lembar brosur A4 full color cetak mesin digital laser.',
                'description' => 'Brosur promosi ukuran A4 menggunakan kertas mengkilap Art Paper 150 gsm dengan opsi lipat dua atau lipat tiga.',
                'pricing_type' => Product::PRICING_SATUAN,
                'unit_label' => 'paket (100 lbr)',
                'base_price' => 135000,
                'min_order' => 1,
                'lead_time_days' => 2,
                'thumbnail' => 'https://images.unsplash.com/photo-1562240020-ce31ccb0fa7d?w=800&h=800&fit=crop&q=70&auto=format',
                'is_featured' => true,
                'sold_count' => 0,
                'variants' => [
                    ['name' => 'Art Paper 150gr (1 Sisi)', 'sku_suffix' => '1S', 'price_delta' => 0, 'is_default' => true],
                    ['name' => 'Art Paper 150gr (2 Sisi)', 'sku_suffix' => '2S', 'price_delta' => 55000],
                ],
                'tiers' => [
                    ['min_qty' => 1, 'max_qty' => 4, 'unit_price' => 135000],
                    ['min_qty' => 5, 'max_qty' => 9, 'unit_price' => 118000],
                    ['min_qty' => 10, 'max_qty' => null, 'unit_price' => 99000],
                ],
                'finishing' => [
                    ['group' => 'Lipatan', 'name' => 'Tanpa Lipat (A4 Rata)', 'price_type' => 'per_unit', 'price' => 0, 'is_default' => true],
                    ['group' => 'Lipatan', 'name' => 'Lipat 2 / Lipat 3', 'price_type' => 'per_unit', 'price' => 20000],
                ],
            ],

        ];

        foreach ($products as $order => $item) {
            $category = $categoryMap[$item['category']];
            $subcategory = $subcategoryMap[$item['subcategory']];

            $product = Product::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $category->id,
                    'subcategory_id' => $subcategory->id,
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'sku' => $item['sku'],
                    'short_description' => $item['short_description'],
                    'description' => $item['description'],
                    'pricing_type' => $item['pricing_type'],
                    'unit_label' => $item['unit_label'],
                    'base_price' => $item['base_price'],
                    'min_order' => $item['min_order'],
                    'min_width' => $item['min_width'] ?? null,
                    'min_length' => $item['min_length'] ?? null,
                    'min_area' => $item['min_area'] ?? null,
                    'lead_time_days' => $item['lead_time_days'],
                    'weight_grams' => 250,
                    'thumbnail' => $item['thumbnail'],
                    'gallery' => [$item['thumbnail']],
                    'file_guidelines' => $item['file_guidelines'] ?? 'Kirim file PDF/CDR/AI/JPG resolusi minimal 300 DPI (atau 150 DPI skala 1:1 untuk spanduk besar), mode warna CMYK, dan tambahkan bleed 3mm.',
                    'is_featured' => $item['is_featured'],
                    'sold_count' => $item['sold_count'],
                    'sort_order' => $order + 1,
                    'is_active' => true,
                ]
            );

            $product->variants()->delete();
            foreach ($item['variants'] as $vIdx => $variant) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'name' => $variant['name'],
                    'sku_suffix' => $variant['sku_suffix'],
                    'price_delta' => $variant['price_delta'],
                    'is_default' => $variant['is_default'] ?? false,
                    'sort_order' => $vIdx + 1,
                    'is_active' => true,
                ]);
            }

            $product->priceTiers()->delete();
            foreach ($item['tiers'] as $tier) {
                PriceTier::create([
                    'product_id' => $product->id,
                    'min_qty' => $tier['min_qty'],
                    'max_qty' => $tier['max_qty'],
                    'unit_price' => $tier['unit_price'],
                ]);
            }

            $product->finishingOptions()->delete();
            foreach ($item['finishing'] as $fIdx => $finishing) {
                FinishingOption::create([
                    'product_id' => $product->id,
                    'group_name' => $finishing['group'],
                    'name' => $finishing['name'],
                    'price_type' => $finishing['price_type'],
                    'price' => $finishing['price'],
                    'is_default' => $finishing['is_default'] ?? false,
                    'sort_order' => $fIdx + 1,
                    'is_active' => true,
                ]);
            }
        }

        // Kategori dan produk contoh versi lama (dokumen A3+, merchandise) belum dikonfirmasi toko, jadi dinonaktifkan.
        Category::whereNotIn('slug', array_column($categories, 'slug'))->update(['is_active' => false]);
        Product::whereNotIn('slug', array_column($products, 'slug'))->update(['is_active' => false]);

        // Dikerjakan bersama mitra percetakan (keterangan pemilik toko, 8 Des 2026): pesanan wajib DP 50%.
        // ID card dan brosur belum dikonfirmasi, jadi tidak ditandai.
        $partnerMade = [
            'spanduk-flexi-china-280gr',
            'backdrop-panggung-flexi-korea-440gr',
            'roll-up-banner-60x160cm-albatros',
            'stiker-a3-bontak-vinyl-transparan',
            'stiker-vinyl-outdoor-meteran',
            'stiker-one-way-vision-kaca',
            'kartu-nama-art-carton-260gr',
        ];
        Product::whereIn('slug', $partnerMade)->update(['is_partner_made' => true]);
    }
}
