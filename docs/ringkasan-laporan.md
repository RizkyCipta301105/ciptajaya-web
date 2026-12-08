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
| Checkout | `/checkout` | Wajib login dan email terverifikasi; pilih ambil di toko atau kirim |
| Riwayat pesanan | `/pesanan` | Filter per status, status bayar, perkiraan selesai |
| Detail pesanan | `/pesanan/{nomor}` | Status, upload dan unduh file desain per item, perkiraan selesai, tombol bayar |
| Bayar | `/pesanan/{nomor}/pay` (POST) | Membuat invoice Xendit (test mode) |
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
| Antrean kerja | `/admin/antrean` | Pesanan lunas yang belum siap, urut dari yang bayar paling dulu, status file, perkiraan selesai, tanda lewat estimasi, tombol cepat Diproses atau Siap diambil/dikirim |
| Pesanan | `/admin/orders`, `/admin/orders/{nomor}` | Cari dan filter, detail, ubah status, unduh file desain |
| Laporan | `/admin/laporan`, `/admin/laporan/ekspor` | Periode hari ini, 7 hari, bulan ini, atau rentang tanggal; omzet, omzet per hari, layanan terlaris, pengeluaran, laba kotor; ekspor CSV |
| Pengeluaran | `/admin/pengeluaran` | Catat, ubah, hapus pengeluaran (tanggal, kategori, jumlah, catatan) |
| Produk | `/admin/products` | Tambah, ubah, hapus produk |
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

Daftar lengkap file per commit bisa dilihat dengan `git show --name-status <commit>`.

## 3. Hasil test terakhir

Dijalankan 8 Desember 2026 dengan `php artisan test` (database SQLite di memori):

| Jumlah test | Lulus | Gagal | Assertion | Status |
| --- | --- | --- | --- | --- |
| 89 | 89 | 0 | 577 | Lulus semua |

`npm run build` juga berhasil pada commit terakhir.

## 4. Status masalah mitra

Diringkas dari [`masalah-mitra.md`](masalah-mitra.md) (dicek terhadap kode per 8 Desember 2026).

**Rumusan masalah kajian:** kelima cakupan sistem yang disarankan (pencatatan pesanan, penghitungan biaya, pengelolaan antrean, pemantauan status, laporan transaksi) sudah ✅.

**10 masalah klasik:** 8 selesai, 1 sebagian, 1 di luar cakupan.

| # | Masalah | Status |
| --- | --- | --- |
| 1 | Pencatatan pesanan manual | ✅ |
| 2 | Salah hitung biaya | ✅ |
| 3 | Antrean belum teratur | ✅ |
| 4 | Status pesanan sulit dipantau | ✅ |
| 5 | Stok kertas, tinta, toner tidak tercatat | ➖ Di luar cakupan |
| 6 | Salah hasil cetak | ⚠️ Belum ada langkah konfirmasi sebelum cetak |
| 7 | Keuangan tidak terstruktur | ✅ |
| 8 | Tergantung pegawai tertentu | ✅ |
| 9 | File pelanggan berantakan | ✅ |
| 10 | Keuntungan sulit dihitung | ✅ Laba kotor per periode; laba per layanan belum |

**Masalah per aspek:**

- Pelayanan pelanggan: 3 ✅, 1 ⚠️ (pelanggan belum melihat nomor antrean).
- Operasional: 3 ✅, 1 ⚠️ (belum ada notifikasi untuk pesanan yang lewat estimasi).
- Manajemen usaha: 1 ✅, 1 ⚠️ (tren pelanggan belum), 1 ❌ (layanan paling untung), 1 di luar cakupan (kebutuhan stok).

**Yang masih bergantung pada data dari toko:**

- Harga spanduk, stiker, kartu nama, dan daftar ATK belum dikonfirmasi pemilik toko.
- Lama pengerjaan spanduk masih perkiraan dari "beberapa hari".
- Pengeluaran belum ada isinya, jadi laba kotor di laporan baru berarti setelah toko mulai mencatat.
- Foto produk masih ilustrasi Unsplash, belum foto asli toko.

**Di luar cakupan:** modul stok bahan sengaja tidak dibuat. Alasannya ada di bagian "Di luar cakupan" pada [`masalah-mitra.md`](masalah-mitra.md).
