# Handoff redesain web Cipta Jaya Printing

Project praktikum Pemrograman Web dan Aplikasi (PENS). Mitra UMKM: **Cipta Jaya Printing**, toko print, fotokopi, spanduk, dan ATK di Pekarungan, Sukodono, Sidoarjo. Tugas Cipta di kelompok: memperbaiki dan mempercantik tampilan web yang sudah dibuat tim.

Stack: Laravel 13, Blade, Tailwind CSS 4 (Vite), Alpine.js, MySQL, Xendit (test mode), DomPDF. Jalan lokal lewat Herd (`printshop.test`).

## Aturan kerja

- Pakai aturan **antislop**, mode **DURING**: terapkan sejak awal, lalu jalankan Delivery Gate (laporan PASS/FAIL dengan bukti) sebelum bilang selesai.
- Jangan mengarang data: angka, testimoni, klaim, harga, cabang, atau link sosmed. Kalau datanya belum ada, kosongkan atau pakai placeholder yang jelas.
- Tidak boleh ada em dash (—) di teks UI.
- Komunikasi santai, bahasa Indonesia, singkat.
- Setelah mengubah kode: `php artisan test` harus hijau dan `npm run build` harus jalan.

## Arah desain: "kertas dan tinta"

Token ada di `resources/css/app.css` (`@theme`).

| Token | Nilai | Dipakai untuk |
| --- | --- | --- |
| `paper` | `#F6F2EA` | Latar halaman (krem kertas) |
| `ink` / `ink-deep` | `#1B1A22` / `#0E0D13` | Teks, harga, tombol utama, footer |
| `magenta` / `magenta-deep` / `magenta-tint` | `#C0185A` / `#99104A` / `#FBE7EE` | Satu-satunya aksen: CTA utama, status aktif, badge keranjang |
| `stone-*` | `stone-500` digelapkan ke `#6B655F` | Teks redup (lolos AA di atas kertas) |
| `whatsapp` | `#0F7A3E` | Cadangan, saat ini tidak dipakai di UI |

- Hijau tidak dipakai (pemilik tidak suka). Jangan menambah warna inti baru.
- Font: **Archivo Variable** via `@fontsource-variable/archivo`. `h1` dan `h2` melebar (`font-stretch: 112%`). Wordmark pakai `[font-stretch:120%]`.
- Motif identitas: `.crop-marks` (tanda potong di sudut gambar) dan `.cmyk-bar` (strip C-M-Y-K di atas dan bawah halaman).
- Harga pakai class `.tabular`.
- Dial: ENERGY 2 / RHYTHM 2 / MOTION 1 (animasi hanya hover dan transisi kecil).
- Teks minimal 12px (`text-xs`). Jangan pakai `text-[10px]` atau `text-[11px]`, label HURUF BESAR dengan tracking lebar, atau `focus:outline-none` tanpa pengganti. Fokus global memakai `:focus-visible` magenta.
- Tombol dan link minimal 44px (`h-11`) di area yang disentuh di HP.

## Data toko (sumber: listing Google Maps "CIPTA JAYA PRINTING")

- Alamat: Pekorungan, Pekarungan, Kec. Sukodono, Kab. Sidoarjo, Jawa Timur 61258
- Jam buka: setiap hari, 07.00–22.00 WIB
- WhatsApp: 0896-9998-2010 (`6289699982010`)
- Maps: `https://www.google.com/maps/search/?api=1&query=CIPTA+JAYA+PRINTING&query_place_id=ChIJr7Jl3Ezi1y0R_4bpIoCCoHs`
- Harga dari pemilik toko, per lembar: print warna Rp2.000, print hitam putih Rp1.000, fotokopi Rp300. Bisa ditunggu (`lead_time_days = 0`).
- Harga dari pemilik toko (8 Des 2026): spanduk Flexi Rp18.000 per m², stiker A3+ Rp5.000 per lembar. Harga grosir tebakan lama dihapus. Selisih harga varian bahan (Flexi 340/440, stiker vinyl) dan finishing masih perkiraan tim.
- Barang ATK (12 item) memakai harga pasaran perkiraan atas permintaan Cipta (8 Des 2026). Tidak butuh file desain dan bisa ditunggu. Cek ulang harganya ke toko, ubah lewat Admin, Produk.
- Foto depan toko asli ada di `public/images/toko/depan-toko.jpg`, tampil di beranda bagian Cara pesan.
- Papan nama toko mencantumkan nomor 0851-0071-0174 dan layanan pengetikan, service komputer/laptop, neon box, undangan, dan yasin. Cipta memastikan nomor WhatsApp yang aktif adalah 0896-9998-2010 (8 Des 2026), jadi web tetap memakai nomor itu.
- Spanduk dan banner dikerjakan bersama mitra percetakan, biasanya beberapa hari. Kalau file sudah final, kadang bisa lebih cepat.
- Cara bayar (dari pemilik toko, 8 Des 2026): pelanggan biasa pesan lewat chat lalu bayar tunai saat mengambil. Web menyediakan dua pilihan: tunai di toko atau online (Xendit).
- Toko tidak mengantar. Semua pesanan diambil di toko, tanpa ongkos kirim.
- Bayar online memakai mode simulasi (`PAYMENT_GATEWAY=simulasi` di `.env`) karena daftar Xendit atau Midtrans butuh data bisnis. Halaman `/simulasi-bayar/{pesanan}` punya tombol berhasil, gagal, dan kedaluwarsa, dan hasilnya dicatat lewat `OrderPaymentService` seperti pembayaran asli. Mode ini hanya aktif di `APP_ENV=local`; di production otomatis mati. Kode Xendit tetap ada, ganti ke `PAYMENT_GATEWAY=xendit` kalau sudah punya kunci.
- Verifikasi email tidak wajib untuk pesan (keputusan 8 Des 2026). Email dikirim lewat Gmail SMTP milik Cipta, pengaturannya di `.env` (`MAIL_*`). Receipt dikirim lewat antrean, jadi `php artisan queue:work` harus jalan.
- Produk yang dikerjakan mitra (spanduk, backdrop, roll banner, stiker, kartu nama, ID card, brosur) wajib DP 50% dan baru dikerjakan setelah DP masuk. Sisanya dibayar saat ambil. ID card dan brosur juga dikerjakan mitra (dikonfirmasi 8 Des 2026). Tanda ini bisa diubah di Admin, Produk ("Dikerjakan mitra").

Data ini ada di `database/seeders/SettingAndBranchSeeder.php` dan `CatalogSeeder.php`.

## Yang sudah dikerjakan (4 Des 2026)

- Seeder: identitas toko asli; kategori Print & Fotokopi dan Alat Tulis (ATK) ditambahkan; data contoh lama (cabang fiktif, dokumen A3+, merchandise, banner promo) dinonaktifkan; `sold_count` di-nol-kan.
- `sold_count` bertambah otomatis saat pesanan lunas (`XenditService::handleWebhook`). Label UI: "dipesan N kali" / "Sering dipesan".
- `Product::leadTimeLabel()`: 0 hari tampil "Bisa ditunggu". Validasi admin `lead_time_days` sekarang `min:0`.
- Layout baru: `layouts/storefront`, `layouts/guest`, `layouts/admin` (pakai nama dari setting `site_name`).
- Halaman baru: `storefront/home`, `components/product-card`, empty state kategori (beda untuk filter kosong dan kategori tanpa produk), profil pindah ke layout storefront, `lang/id.json` untuk teks Breeze.
- Ilustrasi SVG produk dan banner baru di `public/images/` (placeholder, bukan foto asli).
- Test disesuaikan dengan data baru. Status terakhir: 56 test lulus.
- Backup versi lama ada di `_backup_sebelum_redesain/`.

## Belum selesai / perlu dicek

1. ~~Database lokal dan `storage:link`~~ Selesai (7 Des 2026).
2. ~~`printshop.test` di Herd~~ Selesai.
3. Harga spanduk dan stiker A3+ sudah dari toko. Harga kartu nama, backdrop, roll banner, stiker meteran, ID card, brosur, serta selisih varian dan finishing masih estimasi tim.
4. Estimasi 3 hari kerja untuk spanduk masih perkiraan dari "beberapa hari".
5. ATK sudah ada 12 barang dengan harga pasaran perkiraan. Cek ulang ke toko.
6. Foto depan toko asli sudah dipasang di beranda. Foto produk masih ilustrasi Unsplash (daftar dan lisensinya di `docs/foto-unsplash.md`). Ganti lewat Admin, Produk, atau Banner kalau foto asli sudah ada.
7. `.env.example` sudah memakai nama toko dan locale `id` (8 Des 2026). Domain admin contoh `tokoanda.com` sengaja dibiarkan sebagai contoh, isi domain asli di `.env`.
8. ~~File build lama~~ Selesai, `npm run build` membersihkan folder build.
9. Setelah semua beres, hapus folder `_backup_sebelum_redesain/`.
