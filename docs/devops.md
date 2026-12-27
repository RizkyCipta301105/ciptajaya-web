# DevOps: CI, backup, deploy, dan rollback

Dokumen ini menjelaskan cara kode diuji otomatis, cara membackup dan memulihkan data toko, cara deploy ke staging dan production, dan cara kembali ke versi sebelumnya kalau rilis bermasalah.

File yang terlibat:

| File | Isi |
| --- | --- |
| `.github/workflows/ci.yml` | CI: Pint & audit dependensi, test, backup-restore, rollback migrasi, Docker build & scan Trivy |
| `.github/workflows/deploy.yml` | Deploy ke staging atau production lewat SSH |
| `scripts/deploy.sh` | Langkah deploy yang dijalankan di server |
| `Dockerfile`, `.dockerignore` | Build multi-stage 5 target (`runtime` PHP-FPM & `web` Nginx non-root) |
| `compose.yaml`, `.env.docker.example` | Orkestrasi 6 service (`app`, `web`, `worker`, `scheduler`, `mysql`, `redis`) |
| `docker/nginx/default.conf`, `docker/php/php.ini`, `docker/php/zz-app.conf`, `docker/entrypoint.sh` | Konfigurasi Nginx unprivileged, PHP-FPM, OPcache, dan entrypoint container |
| `app/Http/Controllers/HealthCheckController.php` | Endpoint publik `GET /health` (cek DB, cache, izin tulis storage) |
| `app/Console/Commands/BackupCommand.php` | `php artisan app:backup` |
| `app/Console/Commands/RestoreCommand.php` | `php artisan app:restore` |
| `app/Console/Commands/PruneDesignFilesCommand.php` | `php artisan orders:prune-design-files` (retensi file desain) |
| `routes/console.php` | Jadwal otomatis `app:backup` dan `orders:prune-design-files` |
| `app/Http/Middleware/RequestIdMiddleware.php` | Correlation ID `X-Request-Id`, Laravel `Context`, dan log `http.slow_request` |
| `app/Http/Middleware/SecurityHeadersMiddleware.php` | Header keamanan HTTP defensif dan `HSTS` pada HTTPS |
| `app/Support/AuditLogger.php` | Audit logger terstruktur dengan penyaringan field sensitif |
| `app/Services/BackupService.php` | Logika backup dan restore |
| `config/backup.php` | Folder backup, jumlah yang disimpan, path `mysqldump` |
| `.env.staging.example`, `.env.production.example` | Contoh `.env` untuk server |

## Alur CI

Workflow `CI` jalan di setiap push ke branch mana pun dan di setiap pull request. Isinya lima job yang berjalan bersamaan:

| Job | Database / Runtime | Yang dicek |
| --- | --- | --- |
| Code style & dependency audit | PHP 8.3 | `php vendor/bin/pint --test` (blocking) dan ringkasan `composer audit --format=summary` ke GitHub Step Summary |
| Test (SQLite) | SQLite di memori | `composer install`, `npm ci`, `npm run build`, lalu `php artisan test`. Build dijalankan dulu karena halaman Blade butuh `public/build/manifest.json` |
| Backup dan restore (MySQL) | MySQL 8.0 | `migrate --seed`, buat satu file desain contoh, catat jumlah baris `products`, `categories`, `users`, jalankan `app:backup`, hapus semua data dengan `migrate:fresh` tanpa seed, jalankan `app:restore` dengan file backup tadi, lalu pastikan jumlah barisnya sama dan file desain contoh kembali |
| Rollback migrasi (MySQL) | MySQL 8.0 | `migrate --step` (tiap migrasi punya batch sendiri), `migrate:rollback` berulang sampai tabel `migrations` kosong, lalu `migrate` lagi. Semua `down()` ikut teruji satu per satu |
| Docker build & compose | Docker BuildKit + Trivy | Validasi `compose.yaml`, build target `runtime` dan `web`, cek user non-root, ekstensi PHP, `mysqldump`/`mysql`, manifest Vite, `schedule:list`, `nginx -t`, lalu scan kerentanan OS dan library dengan Trivy (`CRITICAL,HIGH`, `ignore-unfixed: true`) |

Kalau salah satu job merah, jangan merge. Buka tab Actions di GitHub, klik job yang gagal, dan baca langkah yang gagal.

MySQL di CI memakai password kosong. Itu database sementara di dalam runner GitHub yang langsung dibuang setelah job selesai, bukan database toko.

## Backup dan restore

### Membuat backup

```bash
php artisan app:backup
```

Hasilnya masuk ke `storage/app/backups/` dengan nama cap waktu WIB:

```
storage/app/backups/
  2026-12-13_221500.sql                 dump database (MySQL)
  2026-12-13_221500-file-desain.zip     isi storage/app/private/design-files/orders
```

- MySQL dibackup dengan `mysqldump --single-transaction`, jadi web tetap bisa dipakai selama backup jalan. Kalau databasenya SQLite, file databasenya disalin dan diberi akhiran `.sqlite`.
- Password database tidak ditulis di perintah `mysqldump`. Command menulisnya ke file sementara berizin 0600 lalu menghapusnya lagi.
- Zip hanya dibuat kalau sudah ada file desain pesanan. Kalau folder masih kosong, command menuliskan "Belum ada file desain, zip tidak dibuat".
- Hanya 7 backup terbaru yang disimpan. Setiap kali `app:backup` jalan, backup yang lebih lama dihapus (file `.sql` dan zip-nya sekaligus). Jumlahnya bisa diubah lewat `BACKUP_KEEP` di `.env`.
- Kalau `mysqldump` tidak ada di PATH (misalnya di Mac yang memakai Homebrew), isi `BACKUP_MYSQLDUMP_BINARY` dan `BACKUP_MYSQL_BINARY` dengan path lengkapnya.

Folder backup ada di server yang sama dengan web. Kalau server rusak, backup ikut hilang. Salin isi `storage/app/backups/` ke tempat lain secara berkala (Google Drive, laptop, atau penyimpanan lain yang dipilih toko).

`app:backup` dan `orders:prune-design-files --days=30` sudah dijadwalkan di `routes/console.php` (WIB, dengan `withoutOverlapping()`):

- `app:backup`: setiap hari pukul 02.00 WIB
- `orders:prune-design-files --days=30`: setiap Minggu pukul 03.00 WIB (menghapus file desain pesanan selesai atau dibatalkan yang melewati retensi, sambil mempertahankan `design_file_name` untuk jejak audit)

Di Docker Compose, jadwal dijalankan oleh service `scheduler` (`php artisan schedule:work`). Di server tanpa Docker, pasang cron `php artisan schedule:run` setiap menit.

### Memulihkan dari backup

```bash
php artisan app:restore 2026-12-13_221500.sql
```

- Command bertanya dulu sebelum mengganti database. Tambahkan `--force` untuk melewati pertanyaan (dipakai di CI dan skrip).
- Semua tabel dihapus dulu, lalu isi file `.sql` diimpor dengan klien `mysql`. Command mengecek dulu bahwa klien `mysql` ada sebelum menghapus tabel.
- Zip file desain dengan cap waktu yang sama ikut diekstrak ke `storage/app/private/`. File yang namanya sama ditimpa, file lain dibiarkan. Pakai `--database-only` kalau hanya mau memulihkan database.
- Untuk memulihkan file desain saja, beri nama zip-nya: `php artisan app:restore 2026-12-13_221500-file-desain.zip`.
- Kalau nama file salah, command menampilkan daftar backup yang tersedia.
- Kalau backup dibuat dari versi kode yang lebih lama, jalankan `php artisan migrate` setelah restore.

Kalau impor gagal di tengah jalan, database bisa setengah terisi. File backup tidak berubah, jadi perbaiki penyebabnya (pesan error dari `mysql` ditampilkan) lalu jalankan restore lagi.

## Lingkungan staging dan production

| Branch | Lingkungan | Contoh `.env` |
| --- | --- | --- |
| `staging` | Staging, tempat mencoba rilis sebelum dipakai pelanggan | `.env.staging.example` |
| `main` | Production, web yang dibuka pelanggan | `.env.production.example` |
| branch lain (`feat/...`) | Tidak di-deploy, hanya dicek CI | |

Alur kerja:

1. Kerjakan fitur di branch `feat/...`, buka pull request ke `staging`.
2. Setelah CI hijau dan di-merge, staging ter-deploy otomatis. Coba di staging.
3. Kalau aman, buka pull request dari `staging` ke `main`. Setelah di-merge, production ter-deploy.
4. Beri tag versi di commit `main` yang baru dirilis (lihat "Rilis dan tag versi").

Perbedaan utama kedua contoh `.env`:

| Pengaturan | Staging | Production |
| --- | --- | --- |
| `APP_ENV` | `staging` | `production` |
| `APP_DEBUG` | `false` | `false` |
| `LOG_LEVEL` | `debug` | `warning` |
| `SESSION_SECURE_COOKIE` | `true` | `true` |
| `MAIL_MAILER` | `log` (email tidak benar-benar terkirim) | `smtp` (Gmail) |
| `PAYMENT_GATEWAY` | `xendit` dengan kunci test | `xendit` dengan kunci live |
| `DB_DATABASE` | `printshop_staging` | `printshop` |

Mode bayar simulasi hanya jalan di `APP_ENV=local`, jadi tidak bisa dipakai di staging maupun production. `TRUSTED_PROXIES` diisi `*` kalau server berada di belakang reverse proxy atau tunnel.

Semua nilai rahasia (`APP_KEY`, password database, password email, kunci Xendit, `ADMIN_PASSWORD`) sengaja dikosongkan. Isi langsung di file `.env` di server, jangan di-commit.

## Deploy

Workflow `Deploy` jalan setelah workflow `CI` lulus di push ke `staging` atau `main`. Workflow ini baru aktif setelah file-nya ada di branch `main`, karena GitHub hanya membaca pemicu `workflow_run` dari branch default.

Selama secrets deploy belum diisi, job deploy selesai dengan catatan "Deploy dilewati" dan tidak menyentuh server apa pun.

### Menyiapkan server (sekali saja)

1. Siapkan PHP 8.3, Composer, Node.js 22, MySQL, dan klien `mysqldump`/`mysql`.
2. Clone repo ke folder aplikasi, misalnya `/var/www/printshop`, dengan remote `origin` yang bisa di-fetch dari server.
3. Salin `.env.staging.example` atau `.env.production.example` menjadi `.env`, isi nilainya, lalu jalankan `php artisan key:generate`.
4. Arahkan web server (Nginx atau Apache) ke folder `public/`.
5. Jalankan queue worker (`php artisan queue:work`) lewat Supervisor atau systemd, karena email receipt dikirim lewat antrean.
6. Buat pasangan kunci SSH khusus deploy. Kunci publiknya masuk ke `~/.ssh/authorized_keys` user deploy di server.

### Mengisi secrets di GitHub

Buka Settings, Environments, lalu buat environment `staging` dan `production` (GitHub juga membuatnya otomatis saat workflow pertama kali jalan). Isi secrets berikut di masing-masing environment:

| Secret | Wajib | Isi |
| --- | --- | --- |
| `DEPLOY_HOST` | Ya | Alamat IP atau domain server |
| `DEPLOY_USER` | Ya | User SSH di server |
| `DEPLOY_SSH_KEY` | Ya | Kunci privat SSH khusus deploy |
| `DEPLOY_PATH` | Ya | Folder aplikasi di server, misalnya `/var/www/printshop` |
| `DEPLOY_PORT` | Tidak | Port SSH, kosong berarti 22 |
| `DEPLOY_KNOWN_HOSTS` | Tidak, tapi disarankan | Hasil `ssh-keyscan <host>` yang sudah dicek. Kalau kosong, workflow mengambilnya sendiri dan memberi peringatan |

Untuk environment `production`, sebaiknya aktifkan "Required reviewers" supaya deploy production menunggu persetujuan.

### Yang dilakukan `scripts/deploy.sh` di server

1. `git fetch` lalu cari commit dari tag, branch, atau hash yang diminta.
2. `php artisan down` (web menampilkan halaman perawatan).
3. `php artisan app:backup` dengan kode dan database yang masih lama.
4. `git checkout` ke commit baru, `composer install --no-dev`, `npm ci`, `npm run build`.
5. `php artisan migrate --force`, `optimize`, dan `queue:restart`.
6. `php artisan up`, juga dijalankan kalau ada langkah yang gagal.
7. Catat versi yang di-deploy dan versi sebelumnya ke `storage/logs/deploy.log`.

Skrip ini juga bisa dijalankan manual di server:

```bash
bash scripts/deploy.sh /var/www/printshop v1.2.0
```

## Rilis dan tag versi

Setiap rilis ke production diberi tag `vX.Y.Z`:

- `X` naik kalau ada perubahan besar yang mengubah cara toko bekerja.
- `Y` naik untuk fitur baru.
- `Z` naik untuk perbaikan kecil.

Setelah `main` ter-deploy dan dicek:

```bash
git checkout main
git pull
git tag -a v1.2.0 -m "Rilis v1.2.0"
git push origin v1.2.0
```

Lihat daftar tag dengan `git tag --sort=-v:refname`. Versi yang sedang jalan di server tercatat di `storage/logs/deploy.log`.

## Rollback kode

Kalau rilis baru bermasalah, deploy ulang tag sebelumnya:

1. Buka tab Actions, pilih workflow Deploy, klik Run workflow.
2. Pilih environment (`production` atau `staging`), isi `ref` dengan tag sebelumnya, misalnya `v1.1.0`.
3. Jalankan. Workflow membackup dulu, lalu memasang kode `v1.1.0`.

Tanpa GitHub Actions, jalankan di server:

```bash
bash scripts/deploy.sh /var/www/printshop v1.1.0
```

Rollback kode tidak membatalkan migrasi. Kalau rilis yang bermasalah menambah migrasi, rollback migrasinya dulu (bagian berikut) sebelum memasang tag lama. Urutannya penting: `down()` dari migrasi baru hanya ada di kode versi baru.

## Rollback migrasi

Lihat migrasi mana yang ikut rilis terakhir:

```bash
php artisan migrate:status
```

Kolom batch menunjukkan migrasi yang jalan bersamaan. Untuk membatalkan N migrasi terakhir:

```bash
php artisan app:backup
php artisan migrate:rollback --step=2 --force
```

- Selalu backup dulu. `down()` sering menghapus kolom atau tabel beserta isinya.
- `--step=N` membatalkan N migrasi terakhir, satu per satu dari yang paling baru.
- Tanpa `--step`, `migrate:rollback` membatalkan seluruh batch terakhir.

Urutan lengkap kalau rilis `v1.2.0` membawa 2 migrasi baru dan harus kembali ke `v1.1.0`:

```bash
cd /var/www/printshop
php artisan app:backup
php artisan migrate:rollback --step=2 --force
bash scripts/deploy.sh /var/www/printshop v1.1.0
```

Kalau rollback migrasi gagal atau datanya rusak, pulihkan dari backup yang dibuat tepat sebelum deploy (`php artisan app:restore <nama-file>.sql`), lalu deploy tag lama.

## Containerization (Docker & Compose)

`Dockerfile` memakai build multi-stage 5 target berbasis tag Alpine yang dipin:

1. `php-base`: `php:8.3-fpm-alpine3.25` dengan `apk upgrade`, ekstensi `bcmath`, `gd` (freetype, jpeg, webp), `intl`, `opcache`, `pcntl`, `pdo_mysql`, `zip`, `redis` (PECL), dan `mariadb-client` untuk `app:backup`/`app:restore`.
2. `composer-deps`: install dependensi produksi (`--no-dev`) menggunakan `composer:2.11` dengan BuildKit bind/cache mount dan authoritative classmap.
3. `assets`: build Vite dan Tailwind CSS 4 menggunakan `node:22-alpine3.25`.
4. `runtime`: berjalan sebagai user non-root `appuser` (UID `1001`), port `9000`, `upload_max_filesize = 55M`, OPcache produksi aktif.
5. `web`: `nginx/nginx-unprivileged:1.31-alpine3.24-slim` non-root, port `8080`, `client_max_body_size 55M`, menyajikan aset `/build/` langsung tanpa berbagi volume root.

`compose.yaml` menjalankan 6 service: `app`, `web`, `worker` (`queue:work`), `scheduler` (`schedule:work`), `mysql:8.0`, dan `redis:8.6-alpine3.23`, lengkap dengan healthcheck, `depends_on: condition: service_healthy`, dan named volumes (`mysql_data`, `redis_data`, `app_storage`).

## Observability, Healthcheck, dan Keamanan

- **Healthcheck (`GET /health`)**: memeriksa koneksi database (`SELECT 1`), round-trip cache, dan izin tulis `storage/app` serta `storage/logs`. Mengembalikan HTTP `200` (`status: ok`) atau `503` (`status: degraded`) dengan `Cache-Control: no-store` tanpa membocorkan detail error internal.
- **Correlation ID & JSON Log**: `RequestIdMiddleware` memvalidasi atau membuat UUID `X-Request-Id`, menyimpannya ke Laravel `Context`, dan mencatat `http.slow_request` bila durasi >= 1000 ms. Channel `stderr_json` di `config/logging.php` mengeluarkan log JSON terstruktur (default di Docker Compose).
- **Audit Log (`AuditLogger`)**: mencatat event bisnis dan keamanan penting (`payment.recorded`, `order.status_updated`, `order.file_reviewed`, `webhook.xendit_processed`, `auth.two_factor_*`, `ops.backup_*`, `ops.restore_*`, `ops.design_files_pruned`) dengan redaksi otomatis pada key sensitif (`password`, `secret`, `token`, `recovery_code`, `recovery_codes`, `two_factor_secret`, `authorization`).
- **Security Headers & Rate Limiting**: `SecurityHeadersMiddleware` menambahkan header defensif (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-Permitted-Cross-Domain-Policies`, dan `Strict-Transport-Security` saat HTTPS). Throttle aktif pada `login` (5/menit), `checkout` (10/menit), `payment-initiate` (15/menit), `design-upload` (15/menit), dan `xendit-webhook` (60/menit).

## Yang masih perlu diputuskan

- Server staging dan production belum ada. Workflow deploy baru jalan setelah server disiapkan dan secrets diisi.
- Tempat menyimpan salinan backup di luar server belum dipilih.
- Domain staging dan production belum ada, jadi `APP_URL` di contoh `.env` masih kosong.
