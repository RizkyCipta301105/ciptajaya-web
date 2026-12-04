# PrintShop — Aplikasi Percetakan Digital Laravel

Aplikasi toko percetakan digital berbasis Laravel, MySQL, Blade, Tailwind CSS, **Xendit Invoices API v2**, dan DomPDF (`barryvdh/laravel-dompdf`).

---

## 1. Persiapan Awal

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

> Catatan keamanan: Jangan pernah menyimpan kunci rahasia (`XENDIT_SECRET_KEY`, `XENDIT_WEBHOOK_TOKEN`, `MAIL_PASSWORD`, `ADMIN_PASSWORD`) di dalam kode. Selalu isi melalui file `.env`.

---

## 2. Konfigurasi `.env`

Salin atau sesuaikan variabel berikut pada file `.env` Anda:

```dotenv
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=printshop
DB_USERNAME=root
DB_PASSWORD=

# Wajib 'database' agar email receipt dikirim asynchronous via queue
QUEUE_CONNECTION=database

# Akun admin seeder & batas domain registrasi
ADMIN_EMAIL_DOMAIN=tokoanda.com
ADMIN_EMAIL=owner@tokoanda.com
ADMIN_PASSWORD=ganti-password-admin

# Xendit Test Mode (ambil dari Xendit Dashboard -> mode Test -> Settings)
XENDIT_SECRET_KEY=xnd_development_xxxxxxxxxxxx
XENDIT_WEBHOOK_TOKEN=token-verifikasi-webhook-xendit
XENDIT_BASE_URL=https://api.xendit.co
XENDIT_INVOICE_DURATION=86400

# Email SMTP (contoh lokal pakai 'log' atau Gmail/Mailtrap)
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=username-smtp
MAIL_PASSWORD=password-smtp
MAIL_FROM_ADDRESS="no-reply@tokoanda.com"
MAIL_FROM_NAME="PrintShop"
```

Di mana mengambil kunci Xendit di Dashboard:
1. Login ke [Xendit Dashboard](https://dashboard.xendit.co/) dan aktifkan switch **Test Mode** di pojok kiri atas.
2. **Secret Key (`XENDIT_SECRET_KEY`)**: buka **Settings** -> **API Keys** -> buat atau salin Secret Key (`xnd_development_...`).
3. **Webhook Verification Token (`XENDIT_WEBHOOK_TOKEN`)**: buka **Settings** -> **Webhooks** -> salin **Webhook Verification Token**.

---

## 3. Menjalankan Server & Queue Worker

Receipt email (beserta lampiran PDF otomatis) menggunakan queue (`ShouldQueue`) dengan `QUEUE_CONNECTION=database`. Jalankan queue worker di terminal terpisah agar email langsung diproses:

```bash
php artisan serve --port=8000
php artisan queue:work
```

Jika menggunakan `MAIL_MAILER=log` untuk uji lokal, hasil email (termasuk link verifikasi akun dan email receipt) dapat diperiksa pada `storage/logs/laravel.log`.

---

## 4. Menghubungkan Webhook Xendit dengan `ngrok`

Xendit membutuhkan URL publik HTTPS untuk mengirim notifikasi webhook ke `POST /xendit/webhook` (sudah dikecualikan dari CSRF):

1. Jalankan tunnel ngrok ke port server Laravel:
   ```bash
   ngrok http 8000
   ```
2. Salin URL HTTPS yang diberikan ngrok (misalnya `https://abcd-1234.ngrok-free.app`).
3. Buka **Xendit Dashboard (Test Mode)** -> **Settings** -> **Webhooks**.
4. Pada bagian **Invoices -> Invoice paid / Invoice expired**, isi Webhook URL dengan:
   ```text
   https://abcd-1234.ngrok-free.app/xendit/webhook
   ```
5. Simpan dan tekan **Test and Save** bila tersedia.

---

## 5. Cara Tes Pembayaran di Xendit Test Mode

1. Login sebagai customer terverifikasi, tambahkan produk ke keranjang, lalu lakukan Checkout hingga masuk ke halaman detail pesanan (`/pesanan/{order_number}`).
2. Pastikan `php artisan queue:work` dan `ngrok http 8000` sedang berjalan.
3. Klik tombol **Bayar Sekarang** — server membuat invoice Xendit dan mengarahkan browser ke halaman checkout **Xendit Test Mode**.
4. Pilih metode pembayaran (misalnya **Virtual Account BCA**, **QRIS**, atau **E-Wallet**), lalu klik tombol **Simulate Payment** di halaman Xendit Test Mode.
5. Setelah simulasi sukses, Xendit akan mengarahkan kembali ke `/pesanan/{order_number}?payment=finish` dan mengirim HTTP POST webhook ke `/xendit/webhook`:
   - Aplikasi memverifikasi header `x-callback-token` dan kecocokan `amount`.
   - Status pembayaran berubah menjadi **Lunas**, status pesanan berubah menjadi **Diproses** (atau tetap **Menunggu File** bila ada item belum mengunggah file desain).
   - Queue worker otomatis mengirim email **Bukti Pembayaran** lengkap dengan lampiran **Receipt PDF**, dan tombol **Unduh Receipt (PDF)** langsung aktif di halaman Transaksi customer.

---

## 6. Menjalankan Pengujian Otomatis

```bash
php artisan test
```
