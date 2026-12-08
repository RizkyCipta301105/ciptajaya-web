# Ringkasan laporan web Cipta Jaya Printing

Ringkasan kondisi web per 8 Desember 2026, untuk laporan praktikum Pemrograman Web dan Aplikasi (PENS). Sumber: daftar route aplikasi (`php artisan route:list`), riwayat commit di repo, hasil `php artisan test`, dan [`masalah-mitra.md`](masalah-mitra.md).

## 1. Fitur web

### Pelanggan

| Fitur | URL | Catatan |
| --- | --- | --- |
| Beranda | `/` | Kategori, produk yang sering dipesan, banner |
| Katalog | `/katalog` | Semua produk aktif |
| Halaman kategori | `/k/{kategori}` | Filter dan urutkan produk, empty state untuk filter kosong dan kategori tanpa produk |
| Halaman produk | `/p/{produk}` | Pilih varian, finishing, ukuran (produk meteran), jumlah; harga dihitung otomatis; lama pengerjaan ("Bisa ditunggu" atau N hari kerja) |
| Keranjang | `/cart` | Tambah, ubah jumlah, hapus item |
| Checkout | `/checkout` | Wajib login (verifikasi email tidak wajib). Semua pesanan diambil di toko. Pilih bayar tunai di toko atau online. Produk yang dikerjakan mitra wajib DP 50% |
| Riwayat pesanan | `/pesanan` | Filter per status, cara bayar, status bayar, perkiraan selesai, pengingat verifikasi email |
| Detail pesanan | `/pesanan/{nomor}` | Status, nomor antrean, upload dan unduh file desain per item, status cek file dan catatan revisi dari toko, perkiraan selesai, total, DP, sisa tagihan, tombol bayar DP atau pelunasan online |
| Bayar online | `/pesanan/{nomor}/pay` (POST) | Membuat tagihan DP atau sisa. Mode demo membuka `/simulasi-bayar/{nomor}` (hanya di lokal); integrasi Xendit siap kalau ada kunci |
| Cek status bayar | `/pesanan/{nomor}/payment-status` | Dipakai halaman detail untuk memperbarui status otomatis |
| Receipt PDF | `/pesanan/{nomor}/receipt` | Hanya untuk pesanan lunas |
| Profil | `/profile` | Ubah data, kata sandi, hapus akun |
| Akun | `/register`, `/login`, `/forgot-password`, `/verify-email` | Daftar, masuk, lupa kata sandi, verifikasi email |
| Halaman error | 403, 404, 419, 429, 500, 503 | Bahasa Indonesia, penyebab dan langkah berikutnya, tetap tampil tanpa database dan aset build |

Webhook pembayaran: `POST /xendit/webhook` (dipanggil Xendit, bukan dibuka pengguna).

### Admin

Semua halaman admin butuh login sebagai admin.

| Fitur | URL | Catatan |
| --- | --- | --- |
| Dashboard | `/admin` | Pesanan dan pendapatan hari ini, pendapatan bulan ini, jumlah pesanan per status, 5 pesanan terbaru |
| Antrean kerja | `/admin/antrean` | Pesanan yang boleh dikerjakan (lunas, DP masuk, atau bayar tunai saat ambil) dan belum siap, urut dari yang paling dulu masuk antrean; keadaan bayar, status file, perkiraan selesai, tanda lewat estimasi, tombol cepat Mulai kerjakan atau Siap diambil |
| Pesanan | `/admin/orders`, `/admin/orders/{nomor}` | Cari dan filter, detail, ubah status, unduh dan cek file desain (File OK atau minta revisi) sebelum cetak, terima pembayaran tunai (DP atau pelunasan) dengan riwayat pembayaran |
| Laporan | `/admin/laporan`, `/admin/laporan/ekspor` | Periode hari ini, 7 hari, bulan ini, atau rentang tanggal; omzet, omzet per hari, layanan terlaris, pengeluaran, laba kotor; ekspor CSV |
| Pengeluaran | `/admin/pengeluaran` | Catat, ubah, hapus pengeluaran (tanggal, kategori, jumlah, catatan) |
| Produk | `/admin/products` | Tambah, ubah, hapus produk; tanda "Dikerjakan mitra" untuk produk yang wajib DP |
| Kategori dan subkategori | `/admin/categories` | Tambah, ubah, hapus kategori dan subkategori |
| Banner | `/admin/banners` | Tambah, ubah, hapus banner beranda |
| Pengaturan toko | `/admin/settings` | Nama situs dan pengaturan toko |
| Cabang | `/admin/branches` | Data toko: alamat, WhatsApp, jam buka |

## 2. Pekerjaan sejak 4 Desember 2026

| Tanggal | Commit | Pekerjaan | File utama |
| --- | --- | --- | --- |
| 4 Des | `9e1b577` | Redesain "kertas dan tinta": layout storefront, guest, dan admin baru; beranda, kartu produk, empty state kategori; data toko asli di seeder; `sold_count` otomatis saat lunas; label "Bisa ditunggu" | `resources/views/layouts/*`, `resources/views/storefront/home.blade.php`, `resources/views/components/product-card.blade.php`, `resources/css/app.css`, `database/seeders/SettingAndBranchSeeder.php`, `database/seeders/CatalogSeeder.php`, `app/Services/XenditService.php`, `app/Models/Product.php`, `lang/id.json` (rincian di [`handoff-redesain.md`](handoff-redesain.md)) |
| 4 Des | `935a70f` | README disesuaikan dengan kondisi project | `README.md` |
| 5 Des | `b1e6027` | Pemetaan masalah mitra, file bantu AI dikeluarkan dari repo | `docs/masalah-mitra.md`, `README.md`, `.gitignore` |
| 7 Des | `8ad5fab` | Foto ilustrasi Unsplash untuk produk dan banner | `database/seeders/CatalogSeeder.php`, `database/seeders/SettingAndBranchSeeder.php`, `docs/foto-unsplash.md`, `resources/views/components/product-card.blade.php`, `resources/views/storefront/{home,product-show,cart}.blade.php`, `resources/views/layouts/storefront.blade.php` |
| 7 Des | `dc21009` | Laporan penjualan per periode dengan ekspor CSV | `app/Http/Controllers/Admin/ReportController.php`, `app/Http/Requests/Admin/SalesReportRequest.php`, `app/Services/Reports/ReportPeriod.php`, `app/Services/Reports/SalesReportService.php`, `resources/views/admin/reports/index.blade.php`, `routes/web.php`, `tests/Feature/AdminSalesReportTest.php` |
| 7 Des | `bcec1a9` | Laporan dan foto dirapikan sesuai aturan antislop (state, kontras, target sentuh) | `app/Services/Reports/SalesReportService.php`, `resources/views/admin/reports/index.blade.php`, `resources/views/storefront/{home,product-show,cart}.blade.php`, `resources/views/layouts/storefront.blade.php` |
| 7 Des | `4701307` | Target sentuh 44px di storefront dan form akun, warna admin ke token desain, halaman error berbahasa Indonesia | `resources/views/errors/*`, `resources/views/layouts/{admin,storefront}.blade.php`, `resources/views/storefront/*`, `resources/views/auth/{login,register}.blade.php`, `resources/views/admin/*/index.blade.php`, `app/Models/Order.php`, `tests/Feature/ErrorPageTest.php` |
| 7 Des | `9d20b73` | Semua kontrol halaman admin minimal 44px di HP, pagination admin baru | `resources/views/admin/**/*.blade.php`, `resources/views/admin/partials/pagination.blade.php`, `resources/views/layouts/admin.blade.php` |
| 8 Des | `55fae9d` | Antrean kerja admin | `app/Http/Controllers/Admin/QueueController.php`, `app/Services/WorkQueueService.php`, `app/Http/Controllers/Admin/OrderController.php`, `app/Http/Requests/Admin/UpdateOrderStatusRequest.php`, `resources/views/admin/queue/index.blade.php`, `tests/Feature/AdminQueueTest.php` |
| 8 Des | `8aeec05` | Perkiraan selesai di halaman pesanan pelanggan, rumus dipindah ke `Order::estimatedCompletionDate()` | `app/Models/Order.php`, `app/Services/WorkQueueService.php`, `app/Http/Controllers/OrderController.php`, `resources/views/storefront/orders-{index,show}.blade.php`, `tests/Feature/OrderEstimateTest.php` |
| 8 Des | `7b729b6` | Pencatatan pengeluaran dan laba kotor di laporan | `app/Models/Expense.php`, `app/Http/Controllers/Admin/ExpenseController.php`, `app/Http/Requests/Admin/SaveExpenseRequest.php`, `database/migrations/2026_12_08_000016_create_expenses_table.php`, `database/factories/ExpenseFactory.php`, `resources/views/admin/expenses/*`, `resources/views/admin/reports/partials/profit.blade.php`, `app/Services/Reports/SalesReportService.php`, `tests/Feature/AdminExpenseTest.php` |
| 8 Des | `b3c00bc` | Dokumen ringkasan laporan ini | `docs/ringkasan-laporan.md` |
| 8 Des | `46fb197` | Pesan validasi dan error akun berbahasa Indonesia (sebelumnya tampil kode seperti `validation.unique`) | `lang/id/{validation,auth,passwords,pagination}.php`, `tests/Feature/Auth/RegistrationTest.php` |
| 8 Des | `2b0b1f8` | Bayar tunai saat ambil dan DP 50% untuk produk mitra; checkout hanya ambil di toko; admin terima pembayaran tunai; Xendit menagih DP atau sisa; ubah status tidak lagi menandai lunas | `app/Services/OrderPaymentService.php`, `app/Http/Requests/Admin/ReceiveCashPaymentRequest.php`, `database/migrations/2026_12_08_000017_add_cash_and_down_payment_to_orders.php`, `app/Models/Order.php`, `app/Services/{CheckoutService,XenditService,WorkQueueService}.php`, `resources/views/storefront/{checkout,orders-index,orders-show}.blade.php`, `resources/views/admin/orders/show.blade.php`, `database/seeders/CatalogSeeder.php`, `tests/Feature/CashAndDownPaymentTest.php` |
| 8 Des | `6801568` | Verifikasi email tidak lagi wajib untuk pesan, diganti pengingat dengan tombol kirim ulang | `routes/web.php`, `app/Http/Controllers/Auth/RegisteredUserController.php`, `resources/views/components/verify-email-reminder.blade.php`, `resources/views/storefront/orders-index.blade.php` |
| 8 Des | `1d29f1d` | Modul stok bahan ditandai di luar cakupan | `docs/masalah-mitra.md`, `docs/ringkasan-laporan.md`, `README.md` |

Daftar lengkap file per commit bisa dilihat dengan `git show --name-status <commit>`.

## 3. Hasil test terakhir

Dijalankan 8 Desember 2026 dengan `php artisan test` (database SQLite di memori):

| Jumlah test | Lulus | Gagal | Assertion | Status |
| --- | --- | --- | --- | --- |
| 112 | 112 | 0 | 838 | Lulus semua |

`npm run build` juga berhasil pada commit terakhir.

## 4. Status masalah mitra

Diringkas dari [`masalah-mitra.md`](masalah-mitra.md) (dicek terhadap kode per 8 Desember 2026).

**Rumusan masalah kajian:** kelima cakupan sistem yang disarankan (pencatatan pesanan, penghitungan biaya, pengelolaan antrean, pemantauan status, laporan transaksi) sudah ✅.

**10 masalah klasik:** 9 selesai, 1 di luar cakupan.

| # | Masalah | Status |
| --- | --- | --- |
| 1 | Pencatatan pesanan manual | ✅ |
| 2 | Salah hitung biaya | ✅ |
| 3 | Antrean belum teratur | ✅ |
| 4 | Status pesanan sulit dipantau | ✅ |
| 5 | Stok kertas, tinta, toner tidak tercatat | ➖ Di luar cakupan |
| 6 | Salah hasil cetak | ✅ File dicek dan disetujui toko sebelum dicetak |
| 7 | Keuangan tidak terstruktur | ✅ |
| 8 | Tergantung pegawai tertentu | ✅ |
| 9 | File pelanggan berantakan | ✅ |
| 10 | Keuntungan sulit dihitung | ✅ Laba kotor per periode; laba per layanan belum |

**Masalah per aspek:**

- Pelayanan pelanggan: 4 ✅.
- Operasional: 3 ✅, 1 ⚠️ (belum ada notifikasi untuk pesanan yang lewat estimasi).
- Manajemen usaha: 1 ✅, 1 ⚠️ (tren pelanggan belum), 1 ❌ (layanan paling untung), 1 di luar cakupan (kebutuhan stok).

**Keputusan dari pemilik toko yang sudah diterapkan:**

- Pelanggan boleh bayar tunai saat mengambil pesanan, sesuai kebiasaan toko. Bayar online lewat Xendit tetap tersedia.
- Toko tidak mengantar, jadi semua pesanan diambil di toko tanpa ongkos kirim.
- Produk yang dikerjakan mitra (spanduk, backdrop, roll banner, stiker, kartu nama, ID card, brosur) wajib DP 50% sebelum dikerjakan.

**Yang masih bergantung pada data dari toko:**

- Harga spanduk dan stiker A3+ sudah dari pemilik toko. Harga kartu nama, backdrop, roll banner, stiker meteran, ID card, brosur, dan varian bahan masih estimasi. ATK memakai harga pasaran perkiraan.
- Lama pengerjaan spanduk masih perkiraan dari "beberapa hari".
- Pengeluaran belum ada isinya, jadi laba kotor di laporan baru berarti setelah toko mulai mencatat.
- Foto depan toko asli sudah dipasang di beranda. Foto produk masih ilustrasi Unsplash.
- Daftar Xendit atau Midtrans butuh data bisnis, jadi bayar online didemokan dengan mode simulasi. Integrasi Xendit sudah dibuat dan dites dengan data tiruan.

**Di luar cakupan:** modul stok bahan sengaja tidak dibuat. Alasannya ada di bagian "Di luar cakupan" pada [`masalah-mitra.md`](masalah-mitra.md).
