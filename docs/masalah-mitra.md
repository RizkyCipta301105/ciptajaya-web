# Masalah mitra dan status solusinya

Dokumen ini memetakan masalah usaha percetakan dari kajian kelompok ke fitur yang sudah ada di web Cipta Jaya Printing. Tujuannya supaya kelihatan masalah mana yang sudah dijawab project ini dan mana yang belum.

Sumber kajian (di luar repo):

- Word: *Permasalahan Klasik pada Usaha Percetakan, Fotokopi, dan Pengetikan*
- Slide: *Masalah Usaha Percetakan, Kajian Usaha Percetakan* (18 November 2026)

Slide adalah versi ringkas dari dokumen Word, isinya sama.

Status dicek terhadap kode per 5 Desember 2026.

## Rumusan masalah

Dari kajian (bagian 6, "Rekomendasi Topik"):

> Belum optimalnya pengelolaan pesanan dan operasional usaha percetakan akibat pencatatan manual.

Cakupan sistem yang disarankan kajian: pencatatan pesanan, penghitungan biaya, pengelolaan antrean, pemantauan status pesanan, dan laporan transaksi.

| Cakupan | Status | Catatan |
| --- | --- | --- |
| Pencatatan pesanan | ✅ Selesai | Pesanan masuk lewat checkout, tersimpan dengan nomor pesanan unik |
| Penghitungan biaya | ✅ Selesai | Harga dihitung sistem dari varian, finishing, dan harga bertingkat |
| Pemantauan status pesanan | ✅ Selesai | 7 status, bisa dilihat pelanggan dan admin |
| Pengelolaan antrean | ⚠️ Sebagian | Ada nomor pesanan dan status, belum ada urutan antrean atau prioritas |
| Laporan transaksi | ⚠️ Sebagian | Dashboard cuma omzet hari ini dan bulan ini, belum ada laporan per periode |

## 10 masalah klasik

| # | Masalah | Status | Bukti di project |
| --- | --- | --- | --- |
| 1 | Pencatatan pesanan manual | ✅ | Tabel `orders` dan `order_items`, `order_number` unik, checkout di `/checkout` |
| 2 | Salah hitung biaya | ✅ | `ProductVariant`, `FinishingOption`, `PriceTier` (harga sesuai jumlah). Harga per lembar print dan fotokopi sudah dari pemilik toko |
| 3 | Antrean belum teratur | ⚠️ | Pesanan bisa difilter per status di `/admin/orders`, tapi daftarnya diurutkan dari yang terbaru, bukan urutan kerja. Belum ada nomor antrean atau prioritas |
| 4 | Status pesanan sulit dipantau | ✅ | Status Menunggu File, Menunggu Pembayaran, Dibayar, Diproses, Siap Diambil/Dikirim, Selesai, Dibatalkan (`Order::statusLabels()`). Pelanggan lihat di `/pesanan` |
| 5 | Stok kertas, tinta, toner tidak tercatat | ❌ | Belum ada modul stok bahan |
| 6 | Salah hasil cetak (ukuran, warna, jumlah) | ⚠️ | Pelanggan memilih varian dan jumlah sendiri, ada catatan per item (`order_items.notes`). Belum ada langkah cek atau konfirmasi sebelum cetak |
| 7 | Keuangan tidak terstruktur | ⚠️ | Pemasukan tercatat otomatis lewat Xendit (`payments`). Pengeluaran belum dicatat |
| 8 | Tergantung pegawai tertentu | ✅ | Harga, pesanan, dan file tersimpan di sistem, bisa dibuka siapa pun yang punya akses admin |
| 9 | File pelanggan berantakan | ✅ | Upload file per item, disimpan per nomor pesanan (`design-files/orders/{order_number}`), format dibatasi PDF, JPG, PNG, ZIP, RAR, maksimal 50 MB |
| 10 | Keuntungan sulit dihitung | ❌ | Belum ada data biaya, jadi laba belum bisa dihitung |

Ringkasan: 5 selesai, 3 sebagian, 2 belum.

## Masalah per aspek

### Pelayanan pelanggan

| Masalah | Status | Bukti |
| --- | --- | --- |
| Harus datang cuma untuk tanya harga | ✅ | Katalog `/katalog`, halaman kategori dan produk menampilkan harga |
| Estimasi waktu pengerjaan tidak jelas | ⚠️ | `Product::leadTimeLabel()` tampil di halaman produk ("Bisa ditunggu" atau N hari kerja). Belum tampil di halaman pesanan. Estimasi spanduk masih perkiraan |
| Belum ada pesanan online dan kirim file terpusat | ✅ | Keranjang, checkout, upload file, bayar Xendit |
| Antrean menumpuk saat musim ramai (skripsi, pendaftaran) | ⚠️ | Pesanan online mengurangi antrean di toko, tapi belum ada pengaturan antrean |

### Operasional

| Masalah | Status | Bukti |
| --- | --- | --- |
| Pegawai lupa mengerjakan pesanan | ⚠️ | Dashboard admin menghitung pesanan per status, belum ada pengingat atau tenggat |
| Hasil cetak tertukar antar pelanggan | ✅ | Tiap file terikat ke nomor pesanan dan item |
| Riwayat pesanan sulit ditelusuri | ✅ | Admin bisa cari nomor pesanan, nama, nomor HP, atau email, plus filter status bayar dan status pesanan |
| Sulit tahu mana pesanan baru, diproses, selesai | ✅ | Hitungan per status di dashboard `/admin` |

### Manajemen usaha

| Masalah | Status | Bukti |
| --- | --- | --- |
| Layanan paling untung tidak diketahui | ❌ | Belum ada data biaya per layanan |
| Laporan harian dan bulanan belum otomatis | ⚠️ | Dashboard: jumlah pesanan hari ini, omzet hari ini, omzet bulan ini. Belum ada laporan per periode atau ekspor |
| Kebutuhan stok sulit diperkirakan | ❌ | Belum ada modul stok |
| Tren pelanggan dan layanan terlaris belum dianalisis | ⚠️ | `sold_count` per produk bertambah saat pesanan lunas, tapi belum ada halaman analitik |

## Ide proyek dari kajian

| Ide | Status di project |
| --- | --- |
| Smart Printing Management System (pesan, antrean, bayar, pantau) | ⚠️ Pesan, bayar, dan pantau sudah. Antrean belum |
| Web-Based Printing Order System (unggah dokumen, estimasi harga otomatis) | ✅ Ini inti project sekarang |
| Inventory Prediction System (prediksi stok kertas dan tinta) | ❌ Di luar cakupan sekarang |
| Digital Queue and Order Tracking (pantau status dari rumah) | ⚠️ Tracking sudah, nomor antrean belum |
| Printing Business Analytics Dashboard (penjualan, untung, terlaris) | ⚠️ Baru omzet dan jumlah pesanan |

## Langkah awal dari kajian

Kajian menyarankan observasi dan wawancara dulu sebelum membangun solusi. Yang sudah dilakukan untuk Cipta Jaya Printing:

- Data toko (alamat, jam buka, WhatsApp) diambil dari listing Google Maps toko.
- Harga print warna, print hitam putih, dan fotokopi didapat langsung dari pemilik toko.
- Proses spanduk (dikerjakan bersama mitra percetakan, biasanya beberapa hari) didapat dari pemilik toko.

Yang belum: harga spanduk, stiker, kartu nama, dan daftar ATK masih perlu dikonfirmasi ke toko. Lihat daftar di [`handoff-redesain.md`](handoff-redesain.md).

## Kalau mau menutup celah

Urutan dari yang paling ringan:

1. **Laporan penjualan per periode dan layanan terlaris.** Datanya sudah ada (`orders`, `order_items`, `sold_count`), tinggal halaman admin baru.
2. **Antrean kerja.** Urutkan pesanan berstatus Dibayar dan Diproses dari yang paling lama, tampilkan perkiraan selesai dari `lead_time_days`.
3. **Estimasi selesai di halaman pesanan pelanggan.** Pakai `lead_time_days` yang sudah ada.
4. **Pencatatan pengeluaran.** Tabel baru untuk biaya (bahan, listrik, perawatan), supaya laba bisa dihitung.
5. **Stok bahan.** Tabel baru untuk kertas, tinta, toner, dengan batas minimum.

Nomor 4 dan 5 butuh data asli dari toko (jenis bahan, biaya rutin), jadi tanyakan dulu ke Cipta sebelum dibuat.
