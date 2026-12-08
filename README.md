# Cipta Jaya Printing

Web toko untuk **Cipta Jaya Printing**, usaha print, fotokopi, spanduk, dan ATK di Pekarungan, Sukodono, Sidoarjo. Dibuat untuk tugas praktikum Pemrograman Web dan Aplikasi (PENS) dengan Cipta Jaya Printing sebagai mitra UMKM.

Pelanggan bisa lihat katalog, hitung harga, upload file desain, checkout, dan bayar lewat Xendit (test mode). Pemilik toko mengelola produk, pesanan, banner, dan pengaturan toko dari halaman admin.

## Masalah yang dijawab

Project ini berangkat dari kajian kelompok soal masalah usaha percetakan: *belum optimalnya pengelolaan pesanan dan operasional akibat pencatatan manual*.

| Masalah | Status |
| --- | --- |
| Pencatatan pesanan manual | ✅ Pesanan online dengan nomor pesanan |
| Salah hitung biaya | ✅ Harga dihitung sistem |
| Status pesanan sulit dipantau | ✅ Status bisa dilihat pelanggan dan admin |
| File pelanggan berantakan | ✅ File tersimpan per pesanan |
| Antrean belum teratur | ✅ Antrean kerja dengan perkiraan selesai, nomor antrean tampil ke pelanggan |
| Salah hasil cetak | ✅ File dicek dan disetujui toko sebelum dicetak, atau diminta revisi |
| Laporan penjualan | ✅ Laporan per periode, layanan terlaris, ekspor CSV |
| Pengeluaran dan laba kotor | ✅ Catat pengeluaran, laba kotor per periode di laporan |
| Stok bahan | ➖ Di luar cakupan (lihat `docs/masalah-mitra.md`) |

Rincian per masalah dan buktinya di kode ada di [`docs/masalah-mitra.md`](docs/masalah-mitra.md).

## Stack

- Laravel 13 (PHP 8.3+), Blade, Laravel Breeze untuk login dan registrasi
- Tailwind CSS 4 lewat Vite, Alpine.js, font Archivo Variable
- MySQL
- Xendit Invoices API v2 (test mode) untuk pembayaran
- DomPDF (`barryvdh/laravel-dompdf`) untuk receipt PDF
- Queue `database` untuk kirim email receipt

## Fitur

**Pelanggan**
- Beranda, katalog (`/katalog`), halaman kategori (`/k/{slug}`), dan detail produk (`/p/{slug}`)
- Varian, opsi finishing, dan harga bertingkat sesuai jumlah
- Keranjang dan checkout
- Upload file desain per item pesanan
- Checkout ambil di toko, pilih bayar tunai saat ambil atau online. Untuk demo, bayar online memakai mode simulasi (`PAYMENT_GATEWAY=simulasi`, hanya di lokal); integrasi Xendit siap dipakai kalau sudah punya kunci. Produk yang dikerjakan mitra wajib DP 50% sebelum dikerjakan
- Riwayat pesanan (`/pesanan`) dengan nomor antrean, perkiraan selesai, sisa tagihan, catatan revisi file dari toko, bayar DP atau pelunasan online, unduh receipt PDF
- Registrasi dan edit profil. Verifikasi email tidak wajib untuk pesan (toko menghubungi lewat nomor HP), tapi dibutuhkan untuk reset kata sandi dan receipt. Pengingat verifikasi tampil di `/pesanan`

**Admin** (`/admin`)
- Dashboard
- Antrean kerja (`/admin/antrean`): pesanan lunas yang belum siap, urut dari yang bayar paling dulu, dengan status file, perkiraan selesai, tanda lewat estimasi, dan tombol cepat Diproses atau Siap diambil/dikirim
- Laporan penjualan (`/admin/laporan`): pilih periode, omzet per hari, layanan terlaris, pengeluaran, laba kotor, ekspor CSV. Omzet hanya dari pesanan lunas
- Pengeluaran (`/admin/pengeluaran`): catat, ubah, dan hapus biaya toko per tanggal dan kategori
- Kelola kategori, subkategori, produk, banner, dan cabang
- Daftar pesanan, ubah status, unduh dan cek file desain sebelum cetak (File OK atau minta revisi), terima pembayaran tunai (DP atau pelunasan)
- Pengaturan toko (nama, tagline, alamat, jam buka, WhatsApp)

Jumlah "dipesan N kali" di produk bertambah otomatis saat pesanan lunas.

## Data toko di seeder

Seeder (`SettingAndBranchSeeder`, `CatalogSeeder`) sudah memakai data asli toko:

- Alamat: Pekorungan, Pekarungan, Kec. Sukodono, Kab. Sidoarjo, Jawa Timur 61258
- Jam buka: setiap hari, 07.00 sampai 22.00 WIB
- WhatsApp: 0896-9998-2010
- Harga per lembar dari pemilik: print warna Rp2.000, print hitam putih Rp1.000, fotokopi Rp300 (bisa ditunggu)

Kategori aktif: Print & Fotokopi, Banner & Spanduk, Cetak Stiker & Label, Kartu Nama & Brosur, Alat Tulis (ATK).

## Desain

Gaya "kertas dan tinta": latar krem kertas, teks tinta gelap, dan magenta sebagai satu-satunya aksen. Token warna ada di `resources/css/app.css`. Detail aturan desain dan catatan redesain ada di [`docs/handoff-redesain.md`](docs/handoff-redesain.md).

## Menjalankan di lokal

### Pakai Laravel Herd (cara yang dipakai sekarang)

```bash
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
```

Isi `.env` (lihat bagian di bawah), lalu:

```bash
mysql -uroot -e "CREATE DATABASE printshop"
php artisan migrate --seed
php artisan storage:link
herd link printshop
```

Buka `http://printshop.test`. Saat mengubah tampilan, jalankan `npm run dev` supaya CSS dan JS ter-update otomatis.

### Tanpa Herd

```bash
php artisan serve --port=8000
```

Lalu set `APP_URL=http://localhost:8000` di `.env`.

### Queue worker

Email receipt dikirim lewat queue. Jalankan di terminal terpisah:

```bash
php artisan queue:work
```

Kalau `MAIL_MAILER=log`, isi email (link verifikasi akun dan receipt) bisa dilihat di `storage/logs/laravel.log`.

## Konfigurasi `.env`

```dotenv
APP_URL=http://printshop.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=printshop
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database

# Akun admin dibuat oleh seeder. Email admin wajib memakai domain ini.
ADMIN_EMAIL_DOMAIN=
ADMIN_EMAIL=
ADMIN_PASSWORD=

# Xendit test mode
XENDIT_SECRET_KEY=
XENDIT_WEBHOOK_TOKEN=
XENDIT_BASE_URL=https://api.xendit.co
XENDIT_INVOICE_DURATION=86400

MAIL_MAILER=log
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="Cipta Jaya Printing"
```

Jangan simpan kunci rahasia (`XENDIT_SECRET_KEY`, `XENDIT_WEBHOOK_TOKEN`, `MAIL_PASSWORD`, `ADMIN_PASSWORD`) di kode. Isi hanya di `.env`, dan `.env` tidak ikut ke Git. Kalau `ADMIN_PASSWORD` dikosongkan, seeder membuat password acak.

Kunci Xendit diambil dari [Xendit Dashboard](https://dashboard.xendit.co/) dalam mode Test:
1. **Secret key**: Settings, API Keys, salin key `xnd_development_...`
2. **Webhook token**: Settings, Webhooks, salin Webhook Verification Token

## Tes pembayaran Xendit

Xendit butuh URL publik HTTPS untuk mengirim webhook ke `POST /xendit/webhook`. Di lokal bisa pakai `herd share` atau ngrok:

```bash
ngrok http 8000
```

1. Di Xendit Dashboard (Test Mode), buka Settings, Webhooks. Isi URL untuk Invoice paid dan Invoice expired dengan `https://<url-publik>/xendit/webhook`.
2. Login sebagai pelanggan, masukkan produk ke keranjang, lalu checkout.
3. Di halaman pesanan, klik **Bayar Sekarang**. Kamu diarahkan ke halaman pembayaran Xendit.
4. Pilih metode bayar, lalu klik **Simulate Payment**.
5. Setelah webhook masuk, status bayar jadi **Lunas** dan pesanan jadi **Diproses** (atau **Menunggu File** kalau masih ada item tanpa file desain). Email receipt dengan lampiran PDF dikirim lewat queue, dan tombol unduh receipt aktif.

## Testing

```bash
php artisan test
```

Status terakhir: 112 test lulus.

## Yang belum selesai

- Harga spanduk, stiker, dan kartu nama masih estimasi tim, belum dikonfirmasi ke toko.
- Estimasi 3 hari kerja untuk spanduk masih perkiraan.
- Daftar barang dan harga ATK belum ada. Halaman ATK sementara mengajak tanya lewat WhatsApp.
- Gambar produk dan banner masih ilustrasi SVG placeholder di `public/images/`, belum foto asli. Foto bisa diunggah lewat admin.
- `.env.example` masih memakai `APP_NAME=printshop` dan domain contoh `tokoanda.com`.
