# Masalah mitra dan status solusinya

Dokumen ini memetakan masalah usaha percetakan dari kajian kelompok ke fitur yang sudah ada di web Cipta Jaya Printing. Tujuannya supaya kelihatan masalah mana yang sudah dijawab project ini dan mana yang belum.

Sumber kajian (di luar repo):

- Word: *Permasalahan Klasik pada Usaha Percetakan, Fotokopi, dan Pengetikan*
- Slide: *Masalah Usaha Percetakan, Kajian Usaha Percetakan* (18 November 2026)

Slide adalah versi ringkas dari dokumen Word, isinya sama.

Status dicek terhadap kode per 9 Desember 2026.

## Rumusan masalah

Dari kajian (bagian 6, "Rekomendasi Topik"):

> Belum optimalnya pengelolaan pesanan dan operasional usaha percetakan akibat pencatatan manual.

Cakupan sistem yang disarankan kajian: pencatatan pesanan, penghitungan biaya, pengelolaan antrean, pemantauan status pesanan, dan laporan transaksi.

| Cakupan | Status | Catatan |
| --- | --- | --- |
| Pencatatan pesanan | ✅ Selesai | Pesanan masuk lewat checkout, tersimpan dengan nomor pesanan unik |
| Penghitungan biaya | ✅ Selesai | Harga dihitung sistem dari varian, finishing, dan harga bertingkat |
| Pemantauan status pesanan | ✅ Selesai | 7 status, bisa dilihat pelanggan dan admin |
| Pengelolaan antrean | ✅ Selesai | Halaman `/admin/antrean`: pesanan yang boleh dikerjakan (lunas, DP sudah masuk, atau bayar tunai saat ambil), urut dari yang paling dulu masuk antrean, dengan nomor urut, status file, perkiraan selesai, tanda lewat estimasi, dan tombol cepat ubah status |
| Laporan transaksi | ✅ Selesai | Halaman `/admin/laporan`: pilih periode (hari ini, 7 hari, bulan ini, rentang tanggal), ringkasan omzet, omzet per hari, layanan terlaris, ekspor CSV. Hanya pesanan lunas |

## 10 masalah klasik

| # | Masalah | Status | Bukti di project |
| --- | --- | --- | --- |
| 1 | Pencatatan pesanan manual | ✅ | Tabel `orders` dan `order_items`, `order_number` unik, checkout di `/checkout` |
| 2 | Salah hitung biaya | ✅ | `ProductVariant`, `FinishingOption`, `PriceTier` (harga sesuai jumlah). Harga per lembar print dan fotokopi sudah dari pemilik toko. Untuk print dokumen, jumlah lembar diisi otomatis dari halaman PDF (pdf.js di browser), dan server menghitung ulang halamannya (`PdfPageCounter`, kolom `design_page_count`). Admin melihat "PDF 12 halaman, dipesan 24 lembar (2 rangkap)" dan peringatan kalau jumlah lembar bukan kelipatan jumlah halaman |
| 3 | Antrean belum teratur | ✅ | `/admin/antrean` mengurutkan pesanan yang belum siap dari waktu masuk antrean paling lama (`WorkQueueService`, kolom `orders.queued_at`). Masuk antrean = saat lunas online, saat DP masuk, atau saat pesan kalau bayar tunai tanpa DP. Perkiraan selesai = tanggal masuk antrean + `lead_time_days` terbesar di item pesanan. Belum ada prioritas manual (misalnya pesanan mendesak didahulukan) |
| 4 | Status pesanan sulit dipantau | ✅ | Status Menunggu File, Menunggu Pembayaran, Dibayar, Diproses, Siap Diambil, Selesai, Dibatalkan (`Order::statusLabels()`). Pelanggan lihat di `/pesanan` |
| 5 | Stok kertas, tinta, toner tidak tercatat | ➖ Di luar cakupan | Sengaja tidak dibuat (keputusan Cipta, 8 Des 2026). Lihat bagian "Di luar cakupan". Uang untuk beli bahan tetap tercatat di `/admin/pengeluaran` kategori Bahan |
| 6 | Salah hasil cetak (ukuran, warna, jumlah) | ✅ | Pelanggan memilih varian dan jumlah sendiri, ada catatan per item. Konfirmasi sebelum cetak: admin mengecek tiap file desain di detail pesanan lalu menandai "File OK, siap cetak" atau "Minta revisi" dengan catatan. Pelanggan melihat catatan revisi dan mengirim file baru, yang harus dicek ulang. Pesanan tidak bisa dipindah ke Diproses atau Siap diambil sebelum semua file disetujui (`order_items.file_review_status`) |
| 7 | Keuangan tidak terstruktur | ✅ | Pemasukan tercatat di `payments`: otomatis untuk Xendit, dan lewat tombol "Terima pembayaran tunai" di detail pesanan admin untuk tunai (DP atau pelunasan, dengan nama admin penerima). Pengeluaran dicatat manual di `/admin/pengeluaran` (tanggal, kategori Bahan, Listrik, Perawatan mesin, Mitra spanduk, Lainnya, jumlah, catatan). Keduanya bisa dilihat per periode di `/admin/laporan`. Data pengeluaran masih kosong sampai toko mulai mencatat |
| 8 | Tergantung pegawai tertentu | ✅ | Harga, pesanan, dan file tersimpan di sistem, bisa dibuka siapa pun yang punya akses admin |
| 9 | File pelanggan berantakan | ✅ | Upload file per item, disimpan per nomor pesanan (`design-files/orders/{order_number}`), format dibatasi PDF, JPG, PNG, ZIP, RAR, maksimal 50 MB |
| 10 | Keuntungan sulit dihitung | ✅ | `/admin/laporan` menampilkan laba kotor = omzet pesanan lunas dikurangi pengeluaran pada periode yang sama, plus pengeluaran per kategori. Angkanya baru berarti setelah pengeluaran rutin dicatat. Laba per layanan belum bisa dihitung |

Ringkasan: 9 selesai, 1 di luar cakupan (stok bahan).

## Masalah per aspek

### Pelayanan pelanggan

| Masalah | Status | Bukti |
| --- | --- | --- |
| Harus datang cuma untuk tanya harga | ✅ | Katalog `/katalog`, halaman kategori dan produk menampilkan harga |
| Estimasi waktu pengerjaan tidak jelas | ✅ | `Product::leadTimeLabel()` tampil di halaman produk ("Bisa ditunggu" atau N hari kerja). Perkiraan selesai per pesanan dihitung di satu tempat, `Order::estimatedCompletionDate()` (tanggal masuk antrean WIB + `lead_time_days` terbesar di item), dan dipakai bersama oleh `/admin/antrean`, daftar pesanan `/pesanan`, dan detail pesanan pelanggan. Sebelum boleh dikerjakan tampil "Dihitung setelah pembayaran" atau "Dihitung setelah DP dibayar". Catatan: angka `lead_time_days` spanduk masih perkiraan, belum dikonfirmasi ke toko |
| Belum ada pesanan online dan kirim file terpusat | ✅ | Keranjang, checkout, upload file. Bayar tunai saat ambil (seperti kebiasaan toko) atau online lewat Xendit. Produk mitra wajib DP 50% |
| Antrean menumpuk saat musim ramai (skripsi, pendaftaran) | ✅ | Pesanan online mengurangi antrean di toko, admin punya urutan kerja di `/admin/antrean`, dan pelanggan melihat nomor antreannya ("Ke-3 dari 7 pesanan") di halaman pesanan |

### Operasional

| Masalah | Status | Bukti |
| --- | --- | --- |
| Pegawai lupa mengerjakan pesanan | ⚠️ | `/admin/antrean` menandai pesanan yang lewat perkiraan selesai. Belum ada notifikasi, jadi admin tetap harus membuka halamannya |
| Hasil cetak tertukar antar pelanggan | ✅ | Tiap file terikat ke nomor pesanan dan item |
| Riwayat pesanan sulit ditelusuri | ✅ | Admin bisa cari nomor pesanan, nama, nomor HP, atau email, plus filter status bayar dan status pesanan |
| Sulit tahu mana pesanan baru, diproses, selesai | ✅ | Hitungan per status di dashboard `/admin` |

### Manajemen usaha

| Masalah | Status | Bukti |
| --- | --- | --- |
| Layanan paling untung tidak diketahui | ❌ | Pengeluaran dicatat per kategori, belum per layanan, jadi laba per layanan belum bisa dihitung. Yang ada baru layanan dengan omzet terbesar |
| Laporan harian dan bulanan belum otomatis | ✅ | `/admin/laporan` menghitung otomatis dari pesanan lunas: jumlah pesanan, omzet, rata-rata per pesanan, dan omzet per hari (WIB), untuk periode apa pun sampai 366 hari. Bisa diekspor ke CSV |
| Kebutuhan stok sulit diperkirakan | ➖ Di luar cakupan | Sengaja tidak dibuat (keputusan Cipta, 8 Des 2026). Lihat bagian "Di luar cakupan" |
| Tren pelanggan dan layanan terlaris belum dianalisis | ⚠️ | Layanan terlaris per periode sudah ada di `/admin/laporan` (jumlah pesanan, jumlah lembar atau m², omzet). Tren pelanggan (pelanggan baru vs langganan) belum |

## Ide proyek dari kajian

| Ide | Status di project |
| --- | --- |
| Smart Printing Management System (pesan, antrean, bayar, pantau) | ✅ Pesan, bayar, pantau, dan antrean kerja admin (`/admin/antrean`) sudah |
| Web-Based Printing Order System (unggah dokumen, estimasi harga otomatis) | ✅ Ini inti project sekarang. Halaman PDF dihitung otomatis jadi jumlah lembar untuk print dokumen |
| Inventory Prediction System (prediksi stok kertas dan tinta) | ➖ Di luar cakupan, sama dengan modul stok |
| Digital Queue and Order Tracking (pantau status dari rumah) | ✅ Status, perkiraan selesai, dan nomor antrean tampil di halaman pesanan pelanggan |
| Printing Business Analytics Dashboard (penjualan, untung, terlaris) | ✅ Penjualan, layanan terlaris, pengeluaran, dan laba kotor per periode ada di `/admin/laporan`. Laba per layanan belum |

## Langkah awal dari kajian

Kajian menyarankan observasi dan wawancara dulu sebelum membangun solusi. Yang sudah dilakukan untuk Cipta Jaya Printing:

- Data toko (alamat, jam buka, WhatsApp) diambil dari listing Google Maps toko.
- Harga print warna, print hitam putih, dan fotokopi didapat langsung dari pemilik toko.
- Proses spanduk (dikerjakan bersama mitra percetakan, biasanya beberapa hari) didapat dari pemilik toko.

- Harga spanduk (Rp18.000 per m²) dan stiker A3+ (Rp5.000 per lembar) didapat dari pemilik toko (8 Des 2026). ATK memakai harga pasaran perkiraan atas permintaan Cipta.

Yang belum: harga kartu nama, backdrop, roll banner, stiker meteran, ID card, brosur, dan harga varian bahan masih estimasi tim. Lihat daftar di [`handoff-redesain.md`](handoff-redesain.md).

## Kalau mau menutup celah

Urutan dari yang paling ringan:

1. **Mulai mencatat pengeluaran asli toko** di `/admin/pengeluaran` (nota bahan, tagihan listrik, servis mesin, bayar mitra spanduk), supaya laba kotor di laporan mencerminkan biaya sebenarnya. Ini pekerjaan data, bukan kode.

Laporan penjualan per periode dan layanan terlaris sudah selesai (7 Des 2026). Bayar tunai saat ambil dan DP 50% untuk produk mitra sudah selesai (8 Des 2026); omzet di laporan tetap dihitung saat pesanan lunas, DP yang belum lunas belum masuk omzet. Antrean kerja admin, perkiraan selesai di halaman pesanan pelanggan, dan pencatatan pengeluaran dengan laba kotor sudah selesai (8 Des 2026). Konfirmasi file sebelum cetak dan nomor antrean untuk pelanggan sudah selesai (9 Des 2026).

Nomor 1 butuh data asli dari toko (biaya rutin), jadi tanyakan dulu ke Cipta. Seeder sengaja tidak berisi pengeluaran contoh.

## Di luar cakupan

**Stok bahan (kertas, tinta, toner) tidak dibuat.** Alasannya:

- Modul stok hanya berguna kalau setiap pemakaian bahan dicatat setiap hari. Untuk toko keluarga kecil yang pesanannya lewat chat dan bayar di tempat, pencatatan seperti itu belum realistis. Data stok yang tidak diperbarui malah menyesatkan.
- Jenis bahan, satuan, dan batas minimumnya belum pernah didata dari toko.
- Uang yang keluar untuk membeli bahan sudah bisa dicatat di `/admin/pengeluaran` (kategori Bahan), jadi tetap masuk perhitungan laba kotor.

Kalau nanti toko butuh, versi yang lebih ringan adalah daftar "bahan perlu dibeli": pegawai cukup menandai bahan yang hampir habis tanpa menghitung jumlahnya.
