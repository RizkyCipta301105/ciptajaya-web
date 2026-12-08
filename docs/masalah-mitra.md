# Masalah mitra dan status solusinya

Dokumen ini memetakan masalah usaha percetakan dari kajian kelompok ke fitur yang sudah ada di web Cipta Jaya Printing. Tujuannya supaya kelihatan masalah mana yang sudah dijawab project ini dan mana yang belum.

Sumber kajian (di luar repo):

- Word: *Permasalahan Klasik pada Usaha Percetakan, Fotokopi, dan Pengetikan*
- Slide: *Masalah Usaha Percetakan, Kajian Usaha Percetakan* (18 November 2026)

Slide adalah versi ringkas dari dokumen Word, isinya sama.

Status dicek terhadap kode per 8 Desember 2026.

## Rumusan masalah

Dari kajian (bagian 6, "Rekomendasi Topik"):

> Belum optimalnya pengelolaan pesanan dan operasional usaha percetakan akibat pencatatan manual.

Cakupan sistem yang disarankan kajian: pencatatan pesanan, penghitungan biaya, pengelolaan antrean, pemantauan status pesanan, dan laporan transaksi.

| Cakupan | Status | Catatan |
| --- | --- | --- |
| Pencatatan pesanan | ✅ Selesai | Pesanan masuk lewat checkout, tersimpan dengan nomor pesanan unik |
| Penghitungan biaya | ✅ Selesai | Harga dihitung sistem dari varian, finishing, dan harga bertingkat |
| Pemantauan status pesanan | ✅ Selesai | 7 status, bisa dilihat pelanggan dan admin |
| Pengelolaan antrean | ✅ Selesai | Halaman `/admin/antrean`: pesanan lunas berstatus Dibayar, Menunggu File, dan Diproses, urut dari yang bayar paling dulu, dengan nomor urut, status file, perkiraan selesai, tanda lewat estimasi, dan tombol cepat ubah status |
| Laporan transaksi | ✅ Selesai | Halaman `/admin/laporan`: pilih periode (hari ini, 7 hari, bulan ini, rentang tanggal), ringkasan omzet, omzet per hari, layanan terlaris, ekspor CSV. Hanya pesanan lunas |

## 10 masalah klasik

| # | Masalah | Status | Bukti di project |
| --- | --- | --- | --- |
| 1 | Pencatatan pesanan manual | ✅ | Tabel `orders` dan `order_items`, `order_number` unik, checkout di `/checkout` |
| 2 | Salah hitung biaya | ✅ | `ProductVariant`, `FinishingOption`, `PriceTier` (harga sesuai jumlah). Harga per lembar print dan fotokopi sudah dari pemilik toko |
| 3 | Antrean belum teratur | ✅ | `/admin/antrean` mengurutkan pesanan lunas yang belum siap dari waktu bayar paling lama (`WorkQueueService`). Perkiraan selesai = tanggal bayar + `lead_time_days` terbesar di item pesanan. Belum ada prioritas manual (misalnya pesanan mendesak didahulukan) |
| 4 | Status pesanan sulit dipantau | ✅ | Status Menunggu File, Menunggu Pembayaran, Dibayar, Diproses, Siap Diambil/Dikirim, Selesai, Dibatalkan (`Order::statusLabels()`). Pelanggan lihat di `/pesanan` |
| 5 | Stok kertas, tinta, toner tidak tercatat | ❌ | Belum ada modul stok bahan |
| 6 | Salah hasil cetak (ukuran, warna, jumlah) | ⚠️ | Pelanggan memilih varian dan jumlah sendiri, ada catatan per item (`order_items.notes`). Belum ada langkah cek atau konfirmasi sebelum cetak |
| 7 | Keuangan tidak terstruktur | ✅ | Pemasukan tercatat otomatis lewat Xendit (`payments`). Pengeluaran dicatat manual di `/admin/pengeluaran` (tanggal, kategori Bahan, Listrik, Perawatan mesin, Mitra spanduk, Lainnya, jumlah, catatan). Keduanya bisa dilihat per periode di `/admin/laporan`. Data pengeluaran masih kosong sampai toko mulai mencatat |
| 8 | Tergantung pegawai tertentu | ✅ | Harga, pesanan, dan file tersimpan di sistem, bisa dibuka siapa pun yang punya akses admin |
| 9 | File pelanggan berantakan | ✅ | Upload file per item, disimpan per nomor pesanan (`design-files/orders/{order_number}`), format dibatasi PDF, JPG, PNG, ZIP, RAR, maksimal 50 MB |
| 10 | Keuntungan sulit dihitung | ✅ | `/admin/laporan` menampilkan laba kotor = omzet pesanan lunas dikurangi pengeluaran pada periode yang sama, plus pengeluaran per kategori. Angkanya baru berarti setelah pengeluaran rutin dicatat. Laba per layanan belum bisa dihitung |

Ringkasan: 8 selesai, 1 sebagian, 1 belum.

## Masalah per aspek

### Pelayanan pelanggan

| Masalah | Status | Bukti |
| --- | --- | --- |
| Harus datang cuma untuk tanya harga | ✅ | Katalog `/katalog`, halaman kategori dan produk menampilkan harga |
| Estimasi waktu pengerjaan tidak jelas | ✅ | `Product::leadTimeLabel()` tampil di halaman produk ("Bisa ditunggu" atau N hari kerja). Perkiraan selesai per pesanan dihitung di satu tempat, `Order::estimatedCompletionDate()` (tanggal bayar WIB + `lead_time_days` terbesar di item), dan dipakai bersama oleh `/admin/antrean`, daftar pesanan `/pesanan`, dan detail pesanan pelanggan. Sebelum lunas tampil "Dihitung setelah pembayaran". Catatan: angka `lead_time_days` spanduk masih perkiraan, belum dikonfirmasi ke toko |
| Belum ada pesanan online dan kirim file terpusat | ✅ | Keranjang, checkout, upload file, bayar Xendit |
| Antrean menumpuk saat musim ramai (skripsi, pendaftaran) | ⚠️ | Pesanan online mengurangi antrean di toko, dan admin punya urutan kerja di `/admin/antrean`. Pelanggan belum bisa melihat nomor antreannya |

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
| Kebutuhan stok sulit diperkirakan | ❌ | Belum ada modul stok |
| Tren pelanggan dan layanan terlaris belum dianalisis | ⚠️ | Layanan terlaris per periode sudah ada di `/admin/laporan` (jumlah pesanan, jumlah lembar atau m², omzet). Tren pelanggan (pelanggan baru vs langganan) belum |

## Ide proyek dari kajian

| Ide | Status di project |
| --- | --- |
| Smart Printing Management System (pesan, antrean, bayar, pantau) | ✅ Pesan, bayar, pantau, dan antrean kerja admin (`/admin/antrean`) sudah |
| Web-Based Printing Order System (unggah dokumen, estimasi harga otomatis) | ✅ Ini inti project sekarang |
| Inventory Prediction System (prediksi stok kertas dan tinta) | ❌ Di luar cakupan sekarang |
| Digital Queue and Order Tracking (pantau status dari rumah) | ⚠️ Tracking sudah. Nomor antrean baru ada di admin, belum tampil ke pelanggan |
| Printing Business Analytics Dashboard (penjualan, untung, terlaris) | ✅ Penjualan, layanan terlaris, pengeluaran, dan laba kotor per periode ada di `/admin/laporan`. Laba per layanan belum |

## Langkah awal dari kajian

Kajian menyarankan observasi dan wawancara dulu sebelum membangun solusi. Yang sudah dilakukan untuk Cipta Jaya Printing:

- Data toko (alamat, jam buka, WhatsApp) diambil dari listing Google Maps toko.
- Harga print warna, print hitam putih, dan fotokopi didapat langsung dari pemilik toko.
- Proses spanduk (dikerjakan bersama mitra percetakan, biasanya beberapa hari) didapat dari pemilik toko.

Yang belum: harga spanduk, stiker, kartu nama, dan daftar ATK masih perlu dikonfirmasi ke toko. Lihat daftar di [`handoff-redesain.md`](handoff-redesain.md).

## Kalau mau menutup celah

Urutan dari yang paling ringan:

1. **Nomor antrean di halaman pesanan pelanggan.** Urutannya sudah ada di `WorkQueueService`, tinggal ditampilkan.
2. **Mulai mencatat pengeluaran asli toko** di `/admin/pengeluaran` (nota bahan, tagihan listrik, servis mesin, bayar mitra spanduk), supaya laba kotor di laporan mencerminkan biaya sebenarnya. Ini pekerjaan data, bukan kode.
3. **Stok bahan.** Tabel baru untuk kertas, tinta, toner, dengan batas minimum.

Laporan penjualan per periode dan layanan terlaris sudah selesai (7 Des 2026). Antrean kerja admin, perkiraan selesai di halaman pesanan pelanggan, dan pencatatan pengeluaran dengan laba kotor sudah selesai (8 Des 2026).

Nomor 2 dan 3 butuh data asli dari toko (biaya rutin, jenis bahan), jadi tanyakan dulu ke Cipta. Seeder sengaja tidak berisi pengeluaran contoh.
