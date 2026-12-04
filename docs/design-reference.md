# Analisis Referensi Desain UI/UX: Printku.co.id & PrintSurabaya.com

Dokumen ini menyajikan analisis mendalam terhadap antarmuka pengguna (UI) dan pengalaman pengguna (UX) dari dua platform e-commerce percetakan digital (web-to-print) di Indonesia: **[Printku.co.id](https://www.printku.co.id)** dan **[PrintSurabaya.com](https://www.printsurabaya.com)**. Keduanya dibangun di atas basis platform *Printsoft*, namun mengadopsi generasi antarmuka, struktur CSS, dan alur pemesanan yang berbeda.

---

## Ringkasan Perbandingan Cepat

| Aspek Desain | Printku.co.id | PrintSurabaya.com |
| :--- | :--- | :--- |
| **Identitas Warna Utama** | Merah Brand (`#E41930`) di atas permukaan putih bersih (`#FFFFFF`) & abu-abu terang (`#F9FAFB`) | Biru Navy (`#264A97`), Biru Aksen (`#1977D2`), Harga Merah (`#BD0808`), Footer Gelap (`#313131`) |
| **Tipografi Utama** | `Helvetica Neue, Helvetica, Arial` & System Sans (`ui-sans-serif, system-ui`) | `Lato` (`Lato-Regular`), `Helvetica Neue, Arial`, serta font display `geobold` / `geoheavy` |
| **Arsitektur CSS & Container** | Hibrida Bootstrap 3 (`html { font-size: 10px }`) + Tailwind CSS (`max-w-screen-xl` / `1280px`) | Bootstrap 3 klasik + kustomisasi `az_theme.css` (`.container` max-width `1170px` / konten `1140px`) |
| **Navigasi Mobile** | Bottom Navigation Bar 5-tab + Slide-up Category Bottom Sheet (3 kolom ikon) | Hamburger menu di atas (tidak berfungsi/kosong) + Bottom Nav 5-tab (hanya muncul di Beranda) |
| **Kartu Produk (Mobile)** | 2 kolom proporsional (`177px` / `167px`), rasio gambar 1:1, sudut membulat (`rounded-xl`), bayangan halus | 3 kolom sempit di Beranda (`109px`) & 2 kolom di Kategori; tinggi kartu tidak rata saat judul panjang |
| **Alur Kalkulator & File Desain** | Kalkulator dimensi/opsi + tabel grosir; **tanpa wajib upload file di awal** (bisa langsung masuk keranjang sebagai tamu) | Kalkulator opsi + tabel grosir; **wajib upload file desain** di halaman produk sebelum klik `BELI` |

---

## Bagian 1: Analisis UI/UX — Printku.co.id

### 1.1 Tangkapan Layar (Screenshots)

#### Tampilan Desktop (`1440×900`)
| Beranda (Homepage) | Halaman Kategori (`/k/media-promosi`) |
| :---: | :---: |
| ![Printku Desktop Beranda](screenshots/printku-desktop-1-beranda.png) | ![Printku Desktop Kategori](screenshots/printku-desktop-2-kategori.png) |

| Detail Produk (`/p/roll-banner-60x160cm-albatros`) | Keranjang (`/cart`) |
| :---: | :---: |
| ![Printku Desktop Detail Produk](screenshots/printku-desktop-3-detail-produk.png) | ![Printku Desktop Keranjang](screenshots/printku-desktop-4-keranjang.png) |

#### Tampilan Mobile (`390×844`)
| Beranda | Halaman Kategori | Detail Produk | Keranjang |
| :---: | :---: | :---: | :---: |
| ![Printku Mobile Beranda](screenshots/printku-mobile-1-beranda.png) | ![Printku Mobile Kategori](screenshots/printku-mobile-2-kategori.png) | ![Printku Mobile Detail Produk](screenshots/printku-mobile-3-detail-produk.png) | ![Printku Mobile Keranjang](screenshots/printku-mobile-4-keranjang.png) |

---

### 1.2 Palet Warna (Hex)

Printku menggunakan sistem variabel CSS (`--az-theme-*` dan `--az-color-*`) dengan tema terang (*high-key light interface*) yang didominasi warna putih dan aksen merah tajam.

| Peran Warna | Kode Hex | Variabel CSS / Selector | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Primary Brand** | `#E41930` | `--az-theme-primary`, `--az-color-primary` | Tombol utama (`BELI`, `Checkout`), ikon keranjang, tab aktif, stepper kuantitas (`-`/`+`) |
| **Primary Hover / Strong** | `#D3192F` | `--az-theme-primary-hover` | Warna hover tombol utama, border tab deskripsi aktif |
| **Primary Light Tint** | `#FFF5F2` | `--az-color-primary-light` | Latar aksen lembut / highlight |
| **Surface / Background Utama** | `#FFFFFF` | `--az-theme-secondary`, `--az-header-bg` | Latar halaman utama, header utama, permukaan kartu produk |
| **Top Bar Background** | `#F2F4F7` | `--az-header-bg-secondary` | Bar utilitas atas (`header-top-bar`) pada desktop |
| **Footer & Neutral Surface** | `#F9FAFB` | `.bg-gray-50` | Latar belakang footer dan tombol urutan non-aktif |
| **Mobile Input / Secondary Bg** | `#F5F5F5` | `--az-color-gray-100` | Latar kotak pencarian mobile, hover tombol sekunder |
| **Heading & Harga Produk** | `#1F2937` | `.text-gray-800` | Judul produk pada kartu, nominal harga, judul seksi |
| **Teks Body Utama** | `#333333` | `body`, `--az-color-text-900` | Teks paragraf, spesifikasi produk, tabel harga |
| **Teks Header Kontras Tinggi** | `#000000` | `--az-header-text` | Tautan header, border pencarian desktop (`1px solid #000000`) |
| **Teks Sekunder / Label** | `#4B5563` / `#666666` | `.text-gray-600`, `--az-color-text-600` | Tautan navigasi footer, label form, breadcrumb |
| **Teks Muted / Non-Aktif** | `#999999` / `#888888` | `--az-color-text-400`, `.bottom-nav-item` | Placeholder input, ikon & label bottom nav non-aktif |
| **Border & Divider** | `#E0E0E0` / `#E5E7EB` | `--az-color-gray-200`, `.border-gray-200` | Garis pemisah header, kartu keranjang, border tabel |
| **WhatsApp Accent** | `#25D366` / `#128C7E` | `.phone-dropdown`, `.chat-modal` | Ikon kontak cabang WhatsApp di header, footer, dan modal chat |

---

### 1.3 Tipografi (Font)

- **Keluarga Font (Font-Family):**
  - **Base / Body (Bootstrap 3):** `"Helvetica Neue", Helvetica, Arial, sans-serif`
  - **Komponen Modern (Tailwind `.font-sans`):** `ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji"`
- **Anomali Skala `rem` (Bootstrap 3 vs Tailwind CSS):**
  - Stylesheet Bootstrap 3 menyetel `html { font-size: 10px; }` dan `body { font-size: 14px; line-height: 1.42857143; }`.
  - Karena utilitas Tailwind menggunakan satuan `rem` yang mengacu pada `html` (`10px`, bukan `16px` standar browser), seluruh kelas tipografi dan spacing Tailwind menyusut menjadi **62,5%** dari ukuran normalnya:
    - `.text-2xl` (`1.5rem`) ter-render sebesar **15px** (line-height `20px`) — digunakan pada harga kartu produk dan teks tombol utama.
    - `.text-xl` (`1.25rem`) ter-render sebesar **12.5px** (line-height `17.5px`) — digunakan pada judul kartu produk (`h3`) dan judul kolom footer.
    - `.text-lg` (`1.125rem`) ter-render sebesar **11.25px** (line-height `17.5px`) — digunakan pada tombol aksi keranjang (`Hapus`, `Tambah Catatan`).
    - `.text-base` (`1rem`) = **10px**; `.text-sm` (`0.875rem`) = **8.75px**; `.text-xs` (`0.75rem`) = **7.5px**.
  - Aturan CSS eksplisit (`px`) pada `general.css`: `14px` untuk `.header-link` dan `.header-search-input`, `13px` untuk item dropdown cabang, `11px` untuk label `.bottom-nav-item`, dan `24px` untuk ikon keranjang.
- **Ketebalan Font (Font Weights):** `400` (teks reguler/link), `500` (label navigasi bawah), `600` (label kontak cabang), `700` (judul produk, harga, header bagian, tombol CTA).

---

### 1.4 Struktur Layout

- **Container Maksimum:** `1280px` (`.max-w-screen-xl mx-auto px-4`).
- **Beranda (Homepage):**
  - *Desktop:* Bagian Hero menggunakan layout asimetris 2 kolom: slider banner utama di kiri (`~881px`) dan 2 kartu promo bertumpuk di kanan (`~384px`). Di bawahnya terdapat strip ikon kategori horizontal (`165px` per kartu) dan baris produk berbentuk *horizontal snap-scroll carousel* dengan **5 kartu terlihat** per baris (`w-1/5`, lebar `~256px`).
  - *Mobile:* Hero menyusut menjadi 1 kolom slider tunggal (tinggi `130px`). Strip ikon kategori disembunyikan (`hide-on-below-xl`), digantikan oleh tab `Kategori` di navigasi bawah. Baris produk menampilkan **2 kartu per baris** (`w-1/2`, lebar `~177.3px`).
- **Halaman Kategori (`/k/media-promosi`):**
  - *Desktop:* Layout 2 kolom — Sidebar `FILTER` di kiri (`~220px`) dan area konten utama di kanan yang memuat bar pengurutan (`Urutkan`) serta grid **5 kolom** (`grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4`, lebar kartu `~196.7px`).
  - *Mobile:* Sidebar filter dan bar pengurutan disembunyikan sepenuhnya. Katalog ditampilkan dalam grid **2 kolom** penuh (`~167.3px` per kartu).
- **Detail Produk (`/p/roll-banner-60x160cm-albatros`):**
  - *Desktop:* Layout 3 kolom — (1) Galeri foto utama + thumbnail di kiri, (2) Spesifikasi, tabel harga grosir berjenjang, dropdown konfigurasi `Select2`, dan tab Deskripsi di tengah, serta (3) Kotak aksi pemesanan di kanan.
  - *Mobile:* Ditumpuk menjadi 1 kolom vertikal dengan *sticky bottom bar* untuk tombol `BELI`.
- **Keranjang (`/cart`):**
  - *Desktop:* Layout 2 kolom — Daftar item keranjang di kiri (dengan kontrol kuantitas, catatan per item, dan hapus) serta kartu `Ringkasan Pesanan` di kanan.
  - *Mobile:* 1 kolom vertikal dengan *sticky bottom bar* berisi total harga dan tombol `Checkout`.

---

### 1.5 Komponen Utama

1. **Header (`.header-wrapper`):**
   - *Desktop (`111.5px`, sticky `top: 0`):* Terdiri dari 2 tingkat. Bar atas (`#F2F4F7`) menampilkan tagline, dropdown WhatsApp per wilayah (`Jakarta pusat`, `Surabaya`), serta tautan `Daftar` | `Log In`. Bar utama (`#FFFFFF`) memuat logo Printku di kiri, kolom pencarian penuh di tengah (`border: 1px solid #000000`, `border-radius: 10px`, tinggi `41px`, ikon kaca pembesar di kiri), dan ikon keranjang merah dengan badge jumlah item di kanan.
   - *Mobile (`62.3px`, sticky `top: 0`):* Bar atas disembunyikan. Bar utama menampilkan logo kecil, kotak pencarian abu-abu (`#F5F5F5`, border `#E0E0E0`), dan ikon keranjang. Tidak menggunakan *hamburger menu*, melainkan mengandalkan *bottom navigation bar* (`60px`).
2. **Kartu Produk (`.product-card`):**
   - Kontainer gambar persegi 1:1 (`.az-img-square`) dengan watermark logo & domain, latar kartu putih (`#FFFFFF`), sudut membulat (`rounded-xl` = `7.5px`), bayangan `.shadow-lg`, dan padding `.p-6` (`15px`).
   - Konten kartu minimalis: hanya judul produk bold (`#1F2937`) dan harga mulai (`Rp ...`). Tidak ada tombol *Quick Add* atau badge rating untuk menjaga tampilan tetap bersih.
   - *Efek Hover (Desktop):* Kartu terangkat ke atas disertai bayangan lebih dalam (`transition-all duration-300 transform hover:-translate-y-2 hover:shadow-2xl`).
3. **Tombol (Buttons):**
   - *Primary (`.btn-primary`):* Latar `#E41930`, teks `#FFFFFF`, border `#E41930`, hover `#D3192F` (`transition: 0.3s ease`). Digunakan pada `BELI` (`36.3px` desktop / `45px` mobile), `Checkout (1)`, dan filter urutan aktif (`Terkait`).
   - *Secondary (`.btn-secondary`):* Latar `#FFFFFF`, border `1px solid #E41930`, teks `#E41930`, berubah menjadi solid `#E41930` dengan teks putih saat di-hover. Digunakan pada tombol `Lanjutkan Belanja`.
   - *Tertiary / Utility:* Tombol stepper `-` / `+` berwarna merah solid (`#E41930`), tombol `Tambah Catatan (Opsional)` dengan border putus-putus (`border-dashed border-gray-300`), dan tombol teks merah `Hapus`.
4. **Footer (`footer.bg-gray-50`):**
   - Latar `#F9FAFB` dengan 5 kolom responsif (`w-1/2 md:flex-1` — 5 kolom sejajar di desktop, 2 kolom per baris di mobile): (1) *Layanan Pelanggan*, (2) *Jelajahi*, (3) *Pembayaran* (BCA & Ambil di Tempat), (4) *Pengiriman* (Gojek, JNE, J&T, POS, SiCepat, TIKI, Wahana), dan (5) *Ikuti Kami* (Facebook, Instagram, TikTok).
   - Bagian bawah memuat hak cipta dan 6 tombol pintasan WhatsApp cabang (`Grogol`, `Semampir`, `Keputih`, `Babatan`, `UPN`, `Lontar`).

---

### 1.6 Pola Navigasi & Alur Pemesanan Cetak

- **Arsitektur Katalog 3 Tingkat:** `Beranda` -> `Kategori` (`/k/...`, menampilkan kartu subkategori `/sk/...`) -> `Subkategori` (`/sk/...`, menampilkan kartu produk `/p/...`) -> `Detail Produk` (`/p/...`).
- **Navigasi Mobile (App-Like Bottom Sheet):** Pada layar mobile, mengetuk tab `Kategori` pada *bottom navigation bar* membuka modal *slide-up bottom sheet* (`.category-modal`) berisi grid 3 kolom dari seluruh 16 kategori utama beserta ikonnya. Tab `Chat` membuka modal pilihan cabang WhatsApp.
- **Alur Kalkulator Cetak & Keranjang Tamu (Guest Cart):**
  - Untuk produk standar (mis. *Roll Banner*), pengguna memilih bahan, laminasi, dan opsi cetak UV melalui dropdown `Select2`, melihat tabel harga grosir (`1-99 pcs` vs `>= 100 pcs`) dan estimasi pengerjaan (`2 HARI`), lalu mengatur jumlah.
  - Untuk produk meteran (mis. *Spanduk Flexi*), halaman produk menampilkan input dimensi `Panjang (m)` dan `Lebar (m)` yang menghitung subtotal secara langsung.
  - **Tanpa Hambatan Upload File di Awal:** Pengguna dapat langsung menekan `BELI` tanpa harus login atau mengunggah file desain terlebih dahulu. Produk langsung masuk ke `/cart`, di mana pengguna bisa menambahkan catatan per item (`Tambah Catatan`). Login baru diminta saat pengguna menekan `Checkout` menuju `/checkout`.

---

### 1.7 Kelebihan dan Kekurangan (Printku.co.id)

#### Kelebihan (Pros)
1. **Alur Keranjang Tanpa Friksi (Guest Add-to-Cart):** Pengunjung dapat mencoba simulasi harga, memasukkan berbagai produk ke keranjang, dan menulis catatan pesanan tanpa dipaksa login atau menyiapkan file desain terlebih dahulu.
2. **Navigasi Mobile Modern & Ramah Jempol:** Penggunaan *bottom navigation bar* 5-tab, *slide-up category sheet* 3 kolom, serta *sticky bottom bar* untuk tombol `BELI` dan `Checkout` memberikan pengalaman menyerupai aplikasi native.
3. **Transparansi Harga Grosir & Estimasi Waktu:** Tabel harga berjenjang dan informasi `Estimasi Pengerjaan` ditempatkan tepat di area *buy box*, sangat membantu pelanggan B2B/percetakan.
4. **Akses Dukungan Multi-Cabang yang Terstruktur:** Alih-alih menumpuk tombol mengambang yang menutupi layar, kontak WhatsApp cabang dikelompokkan dengan rapi di dalam dropdown header, modal tab `Chat`, dan baris bawah footer.

#### Kekurangan (Cons)
1. **Fitur Filter & Sortir Hilang di Tampilan Mobile:** Pada halaman kategori/subkategori mobile (`390×844`), sidebar `FILTER` maupun bar `Urutkan` (`Terkait`, `Terbaru`, `Terlaris`, `Harga`) disembunyikan tanpa tombol pengganti, sehingga pengguna mobile tidak dapat mengurutkan harga.
2. **Konflik Skala `rem` Bootstrap 3 vs Tailwind CSS:** Deklarasi `html { font-size: 10px }` membuat seluruh utilitas ukuran teks dan jarak Tailwind menyusut (`text-xl` hanya `12.5px`, `text-sm` hanya `8.75px`), menghasilkan teks sekunder yang terlalu kecil.
3. **Tidak Ada Area Upload Desain & Panduan File di Halaman Produk:** Pelanggan baru tidak mengetahui kapan atau bagaimana file desain dikirimkan (apakah setelah checkout atau via WhatsApp/email), serta tidak ada informasi batas ukuran file, resolusi DPI, atau *bleed*.
4. **Tidak Ada Menu Kategori Permanen di Header Desktop:** Saat berada di halaman produk atau keranjang pada desktop, pengguna tidak memiliki *mega-menu* atau dropdown kategori di header untuk berpindah kategori dengan cepat.
5. **Sejumlah Bug Visual & Konten Katalog:** Pada beranda mobile, teks judul banner hero bertabrakan dengan indikator titik (*pagination dots*); breadcrumb mobile terpotong terlalu pendek (`Media Prom..`); tautan `Help Center` di footer mengarah ke `/page/404`; serta terdapat produk pakaian/jersey yang menampilkan harga `Rp 0`.

---

## Bagian 2: Analisis UI/UX — PrintSurabaya.com

### 2.1 Tangkapan Layar (Screenshots)

#### Tampilan Desktop (`1440×900`)
| Beranda (Homepage) | Halaman Kategori (`/k/cetak-sticker`) |
| :---: | :---: |
| ![PrintSurabaya Desktop Beranda](screenshots/printsurabaya-desktop-1-beranda.png) | ![PrintSurabaya Desktop Kategori](screenshots/printsurabaya-desktop-2-kategori.png) |

| Detail Produk (`/p/sticker-stiker-bontak-cromo-a3-plus-32x48cm`) | Keranjang (`/cart`) |
| :---: | :---: |
| ![PrintSurabaya Desktop Detail Produk](screenshots/printsurabaya-desktop-3-detail-produk.png) | ![PrintSurabaya Desktop Keranjang](screenshots/printsurabaya-desktop-4-keranjang.png) |

#### Tampilan Mobile (`390×844`)
| Beranda | Halaman Kategori | Detail Produk | Keranjang |
| :---: | :---: | :---: | :---: |
| ![PrintSurabaya Mobile Beranda](screenshots/printsurabaya-mobile-1-beranda.png) | ![PrintSurabaya Mobile Kategori](screenshots/printsurabaya-mobile-2-kategori.png) | ![PrintSurabaya Mobile Detail Produk](screenshots/printsurabaya-mobile-3-detail-produk.png) | ![PrintSurabaya Mobile Keranjang](screenshots/printsurabaya-mobile-4-keranjang.png) |

---

### 2.2 Palet Warna (Hex)

PrintSurabaya menggunakan skema warna korporat berbasis Biru Navy (`#264A97`) dengan kontras harga berwarna merah tua (`#BD0808`) dan footer gelap (`#313131`).

| Peran Warna | Kode Hex | Variabel CSS / Selector | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Primary Brand Navy** | `#264A97` | `.btn-three`, `.btn-upload`, `.header-second` | Tombol utama (`BELI`, `Lanjutkan Belanja`, `Upload File`), border kotak pencarian (`2px solid #264A97`), garis bawah tab aktif |
| **Primary Navy Hover** | `#0B307D` | `.btn-three:hover`, `.btn-upload:hover` | State hover dan fokus pada tombol utama |
| **Secondary / Accent Blue** | `#1977D2` | `.btn-one`, `.box-product-material-width ul li.active` | Tombol `Daftar` di header, pil varian/bahan aktif, judul subkategori |
| **Link & Utility Blue** | `#3273DC` / `#37589E` | `.header-first a`, `.drawer-menu` | Tautan bar atas, ikon kaca pembesar, teks tab navigasi bawah mobile |
| **Price & Alert Red** | `#BD0808` | `.box-product-price` | Nominal harga produk pada kartu katalog dan halaman detail |
| **Focus Glow Red** | `#D3281F` | `.input-field:focus` | Efek `box-shadow` saat input teks menerima fokus |
| **WhatsApp Green** | `#25D366` / `#4FB273` | `.float-button` | Tombol mengambang `"Kami Sedang Online"` dan ikon bagikan WhatsApp |
| **Legacy Theme Lime** | `#BED73E` / `#9DB520` | `az_theme.css` | Warna tema lama yang masih tersisa di stylesheet dasar sebelum di-override oleh `#264A97` |
| **Surface / Background Utama** | `#FFFFFF` | `body`, `.header-second`, `.box-category` | Latar halaman, header utama, kotak sidebar kategori |
| **Top Bar Background** | `#EFEFEF` | `.header-first` | Bar informasi kontak dan jam operasional di bagian paling atas |
| **Card Surface & Strip** | `#F5F5F5` / `#E8E8E8` | `.box-product-home`, `.box-product-home-detail` | Latar kartu produk (`#F5F5F5`) dan strip bawah judul/harga (`#E8E8E8`, hover `#F9F9F9`) |
| **Footer Dark Surface** | `#313131` / `#151515` | `.footer`, `.copyright` | Latar footer utama (`#313131`) dan bar hak cipta paling bawah (`#151515`) |
| **Teks Utama** | `#333333` / `#363636` | `body`, `.box-product-name` | Judul produk, teks deskripsi, isi tabel harga |
| **Teks Sekunder / Muted** | `#555555` / `#747474` / `#999999` | `.muted`, `.footer a` | Label sekunder, pil varian non-aktif, tautan di dalam footer gelap |
| **Border & Divider** | `#E8E8E8` / `#DBDBDB` / `#CCCCCC` | `.btn-two`, `.header-second` | Garis bawah header (`#E8E8E8`), border tombol `Login` & pencarian mobile (`#DBDBDB`) |

---

### 2.3 Tipografi (Font)

- **Keluarga Font (Font-Family):**
  - **Utama (`@font-face`):** `'lato'` (`Lato-Regular.ttf`), dengan fallback ke `"Helvetica Neue", Helvetica, Arial, sans-serif`.
  - **Display / Marketing (`@font-face`):** `'geobold'` dan `'geoheavy'` — digunakan secara khusus pada blok promosi `"WHY CHOOSE PRINTSURABAYA.COM"`.
  - **Widget Mengambang:** `Arial` pada `.float-button` (tombol WhatsApp).
- **Ukuran & Hierarki Teks:**
  - **Heading Seksi Kategori (`.head-category`):** `20px`, margin `30px 0 10px`.
  - **Judul Produk di Kartu (`.box-product-name`):** `15px`, `font-weight: 700` (bold), dengan tinggi tetap `height: 42px` pada halaman kategori (namun `height: auto` pada beranda).
  - **Judul Detail Produk (`h2`):** `font-weight: 700`, menyesuaikan ke `17px` pada layar mobile (`<768px`).
  - **Judul Subkategori (`.subcategory-desc`):** `16px`, `font-weight: 700`.
  - **Teks Widget WhatsApp (`.float-button`):** `17px`.
  - **Input & Ikon Pencarian:** `14px`.
  - **Navigasi Bawah Mobile (`.drawer-menu`) & Meta Label:** `12px` (rating dan label bagikan menyusut hingga `10px–12px` dengan `line-height: 1`).

---

### 2.4 Struktur Layout

- **Framework & Container:** Menggunakan grid Bootstrap 3 standar (`.container` dengan `max-width: 1170px` pada layar `>=1200px`, lebar area konten efektif `1140px` ditambah padding `15px` kiri-kanan).
- **Beranda (Homepage):**
  - *Desktop:* Area Hero dibagi menjadi 2 kolom: **22% (`250.8px`)** sidebar vertikal `KATEGORI` (`.col-category`) di kiri dan **78% (`889.2px`)** slider banner promosi di kanan. Di bawahnya, setiap kategori ditampilkan sebagai baris *Slick Carousel* yang memuat **6 kartu produk per baris** (ukuran kartu `~182px × 235.4px`).
  - *Mobile:* Sidebar kategori disembunyikan; slider banner mengambil lebar penuh `100%`. Baris produk carousel menampilkan **3 kartu per baris** dalam layar `390px` (lebar kartu hanya `~109px`), menyebabkan teks judul terlipat menjadi banyak baris.
- **Halaman Kategori (`/k/cetak-sticker`):**
  - *Desktop:* Grid penuh **4 kolom** tanpa sidebar filter di kiri.
  - *Mobile:* Grid **2 kolom**.
- **Detail Produk (`/p/sticker-stiker-bontak-cromo-a3-plus-32x48cm`):**
  - *Desktop:* Layout 2 kolom (50:50 / 7:5 Bootstrap grid) — Kolom kiri memuat gambar produk utama, thumbnail, serta tab *Deskripsi Produk* & *Ulasan Produk*. Kolom kanan memuat judul, tombol bagikan sosial, rating bintang, pemilih bahan (`Pilih Produk dan Bahan`), tabel harga grosir 5 jenjang, 3 dropdown `Select2` finishing (`Laminasi`, `Potong Pola`, `Finishing Potong`), kolom `Keterangan`, tombol `Upload File` + progress bar, stepper kuantitas, ringkasan `Waktu Pengerjaan` (`1 HARI`) & `Total Harga`, serta tombol `BELI`.
  - *Mobile:* Ditumpuk menjadi 1 kolom vertikal dengan *sticky bottom bar* penuh untuk tombol `BELI`.
- **Keranjang (`/cart`):**
  - Menampilkan breadcrumb + indikator langkah pemesanan (5 step sprite), diikuti kotak status keranjang (`Daftar belanja masih kosong`) dan tombol CTA `Lanjutkan Belanja` berwarna navy.

---

### 2.5 Komponen Utama

1. **Header (`.header-first` & `.header-second`):**
   - *Desktop (`~91.4px` total):* Bar atas (`34.7px`, latar `#EFEFEF`) berisi nomor telepon, WhatsApp, jam kerja, serta tautan `Cara Pemesanan` dan `Konfirmasi Pembayaran`. Bar utama (`56.7px`, latar `#FFFFFF`, `border-bottom: 1px solid #E8E8E8` + shadow) memuat logo di kiri (`20%`), kotak pencarian dengan border tebal (`2px solid #264A97`), ikon keranjang (membuka popover ringkasan belanja), serta tombol `Login` dan `Daftar`. Saat halaman di-scroll, `.header-first` bergeser naik (`top: -2.15rem`) dan `.header-second` tetap menempel (*sticky*).
   - *Mobile (`55.7px`):* Menampilkan ikon logo `"P"` berukuran `30×30px` di kiri, kotak pencarian ber-border `#DBDBDB` (`border-radius: 4px`) di tengah, dan tombol hamburger (`i.fa-bars`) di kanan. Ikon keranjang dan tombol Login/Daftar disembunyikan.
2. **Kartu Produk (`.box-product-home`):**
   - Berbentuk kotak tegas tanpa sudut membulat (`border-radius: 0`), latar atas `#F5F5F5` untuk area gambar, dan strip bawah `#E8E8E8` (`padding: 5px`, rata tengah) untuk judul produk bold `15px` (`#333333`) serta harga bold (`#BD0808`).
   - **Perilaku Harga Kartu:** Kartu katalog menampilkan **harga jenjang grosir termurah** (mis. `Rp 4.000` untuk pembelian `>= 1000` lembar) tanpa keterangan `"Mulai dari"`, sedangkan saat halaman produk dibuka, harga default untuk `1` lembar adalah `Rp 6.000`.
3. **Tombol (Buttons):**
   - *Primary CTA (`.btn-three`):* Latar `#264A97`, teks `#FFFFFF`, `border-radius: 5px`, hover `#0B307D`. Digunakan untuk `BELI` dan `Lanjutkan Belanja`.
   - *Accent Action (`.btn-one`):* Latar `#1977D2`, teks `#FFFFFF`, `border-radius: 5px`. Digunakan untuk tombol `Daftar`.
   - *Secondary Outline (`.btn-two`):* Latar `#FFFFFF`, border `1px solid #DBDBDB`, teks `#333333`, `border-radius: 5px`, hover `#E0DDDD`. Digunakan untuk tombol `Login`.
   - *Upload Button (`.btn-upload`):* Latar `#264A97`, teks `#FFFFFF`, lebar tetap `130px` (membuat teks `Upload File` terpotong menjadi 2 baris).
4. **Footer (`.footer` & `.copyright`):**
   - *Desktop (`321.9px` + `50px`):* Latar gelap `#313131` dengan 4 kolom: (1) Tautan tentang `printsurabaya.com`, (2) `Kontak` (alamat Jl. Gubeng Kertajaya, telepon, email), (3) `Metode Pembayaran` (logo bank), dan (4) `Social Media`. Diikuti bar `#151515` berisi teks hak cipta.
   - *Mobile:* Disederhanakan menjadi tautan baris tunggal (`printsurabaya.com | Status Order | Blog`), ikon sosial media, dan bar hak cipta.

---

### 2.6 Pola Navigasi & Alur Pemesanan Cetak

- **Menu Kategori Flyout (Desktop Homepage):** Di beranda desktop, kotak `.box-category` menampilkan 11 kategori utama dengan ikon di sisi kiri. Mengarahkan kursor atau mengklik kategori akan memunculkan panel flyout `.box-subcategory` di sebelah kanannya.
- **Breadcrumb & Stepper 5-Langkah:** Halaman dalam menampilkan jejak navigasi (`Home > Cetak Stic.. > ...`) di kiri dan gambar *sprite* indikator 5 tahapan transaksi di kanan.
- **Kegagalan Navigasi Mobile di Halaman Dalam:**
  - Di beranda mobile, terdapat *bottom navigation bar* 5-tab (`Home`, `Whatsapp`, `Transaksi`, `Keranjang`, `Akun`).
  - Namun ketika pengguna masuk ke halaman Kategori (`/k/...`), Detail Produk (`/p/...`), atau Keranjang (`/cart`), **bottom navigation bar tersebut hilang**, ikon keranjang di header disembunyikan, dan **tombol hamburger (`fa-bars`) di kanan atas tidak berfungsi** karena elemen `.container-menu-xs` kosong di DOM. Akibatnya, pengguna mobile hanya bisa kembali ke beranda dengan mengetuk logo `"P"` di kiri atas.
- **Alur Kalkulator Cetak & Wajib Upload File:**
  - Halaman detail produk berfungsi sebagai kalkulator *all-in-one*: perubahan bahan, laminasi, potong pola, finishing potong, dan kuantitas langsung memperbarui `Total Harga`.
  - **Validasi Wajib Upload File:** Berbeda dengan Printku, menekan tombol `BELI` di PrintSurabaya tanpa mengunggah file desain (`PDF, JPG, ZIP, RAR max 50Mb`) akan **diblokir** oleh modal peringatan Bootbox: *"Harap upload file desain"*.

---

### 2.7 Kelebihan dan Kekurangan (PrintSurabaya.com)

#### Kelebihan (Pros)
1. **Kalkulator Cetak & Upload File Terintegrasi Satu Halaman:** Seluruh proses konfigurasi spesifikasi cetak (bahan, laminasi, jenis potongan, catatan, hingga upload file desain `max 50MB`) berada di satu layar tanpa perlu berpindah halaman.
2. **Eksplorasi Kategori Cepat di Beranda Desktop:** Kombinasi sidebar kategori vertikal dengan flyout subkategori dan *carousel* 6 kolom per kategori memudahkan pembeli desktop memindai banyak produk sekaligus.
3. **Indikator Tahapan Pemesanan & Informasi Kontak Jelas:** Kehadiran *stepper* visual di area breadcrumb serta informasi alamat fisik, jam operasional, dan nomor telepon/WhatsApp memberikan rasa aman bagi pelanggan lokal.

#### Kekurangan (Cons)
1. **Navigasi Mobile Rusak di Halaman Dalam (Critical UX Issue):** Tombol hamburger (`fa-bars`) tidak membuka menu apa pun (`.container-menu-xs` kosong), sementara *bottom navigation bar* dan ikon keranjang menghilang di luar halaman beranda.
2. **Tabrakan Elemen Mengambang (Floating UI Collisions):**
   - Tombol WhatsApp mengambang (`"Kami Sedang Online"`) menutupi dropdown `Select2` pilihan bahan pada halaman Detail Produk mobile dan berhimpitan dengan *bottom navigation bar* di Beranda mobile.
   - Tombol *scroll-to-top* kotak hitam menumpuk di atas *sticky bottom bar* `BELI` pada mobile dan bertabrakan dengan tombol WhatsApp pada desktop.
3. **Kartu Produk Mobile Terlalu Sempit (3 Kolom di Layar `390px`):** Memaksakan 3 kartu produk dalam satu baris carousel di layar mobile (`~109px` per kartu) membuat judul produk terpotong menjadi 3–4 baris, tinggi kartu tidak seragam (`171px` vs `156px`), dan tombol panah carousel menutupi gambar produk.
4. **Inkonsistensi Harga Katalog vs Halaman Produk & UI Upload Membingungkan:**
   - Harga yang tertera di kartu katalog adalah harga kuantitas tertinggi (`Rp 4.000` untuk `>= 1000` lembar) tanpa label *"Mulai dari"*, sehingga terasa menyesatkan saat harga satuan di halaman produk ternyata `Rp 6.000`.
   - Indikator *progress bar* di samping tombol `Upload File` sudah menampilkan warna biru `100%` sejak halaman baru dimuat (sebelum ada file yang dipilih).
5. **Kontras Footer Rendah & Tidak Ada Filter/Sortir Kategori:** Tautan berwarna `#555555` / `#747474` di atas latar footer `#313131` sangat sulit dibaca (gagal standar kontras WCAG AA), halaman kategori tidak memiliki fitur filter maupun pengurutan harga, serta beberapa produk tidak memiliki gambar (*"NO IMAGE AVAILABLE"*).

---

## Bagian 3: Rekomendasi Desain (Best Practices dari Kedua Situs)

Jika Anda sedang merancang situs *web-to-print* baru menggunakan kedua situs ini sebagai referensi, berikut adalah kombinasi pola terbaik yang direkomendasikan:

1. **Gunakan Sistem Kartu, Grid Mobile 2-Kolom, dan Navigasi Bawah dari Printku.co.id:**
   - Pertahankan *bottom navigation bar* 5-tab dan *slide-up category sheet* di mobile, tetapi pastikan fitur **Filter & Urutkan** tetap tersedia di mobile melalui tombol *sticky/floating bar* (`Filter | Urutkan`).
   - Gunakan grid **2 kolom** pada layar mobile (`390px`) dan **4–5 kolom** pada desktop (`1280px`) dengan rasio gambar `1:1` dan tinggi kartu yang konsisten.
   - Hindari mengatur `html { font-size: 10px }` jika menggunakan Tailwind CSS agar skala tipografi `rem` tetap proporsional (`1rem = 16px`).
2. **Gabungkan Fleksibilitas Keranjang Printku dengan Fitur Upload File PrintSurabaya:**
   - Sediakan area **Upload File Desain** yang jelas di halaman produk seperti PrintSurabaya (lengkap dengan info format `PDF, JPG, PNG, ZIP` dan batas ukuran), **namun jadikan opsional (atau sediakan pilihan *"Upload File Nanti / Kirim via WhatsApp"*)** agar pengguna tetap bisa memasukkan barang ke keranjang untuk cek total harga seperti di Printku.
3. **Transparansi Harga Grosir:**
   - Jika menampilkan harga grosir terendah pada kartu produk katalog, wajib tambahkan label kecil **`Mulai dari`** di atas nominal harga, atau tampilkan harga satuan dasar disertai badge **`Harga Grosir Tersedia`**.
4. **Rapikan Elemen Mengambang (Floating Widgets):**
   - Jangan menumpuk widget WhatsApp, tombol *scroll-to-top*, dan *sticky bottom CTA bar* di area bawah yang sama pada layar mobile. Integrasikan pintasan WhatsApp ke dalam tab `Chat` pada *bottom navigation bar* seperti yang diterapkan oleh Printku.
