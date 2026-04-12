# 🏆 Presentasi Platform Lunara Sports
*Panduan Referensi untuk Presentasi Visi, Misi, dan Fitur Lunara*

---

## 1. Latar Belakang (Mengapa Lunara Dibuat?)
Industri penyewaan sarana olahraga (GOR) saat ini masih banyak yang berjalan secara **konvensional**. Beberapa masalah utama yang sering terjadi di lapangan adalah:
*   **Booking Manual yang Merepotkan:** Pelanggan harus menelpon atau chat WhatsApp admin GOR, menunggu balasan, dan sering terjadi bentrok jadwal (double-booking).
*   **Manajemen Keuangan yang Bocor:** Pembayaran tunai atau transfer manual rentan terhadap salah catat, uang terselip, atau bahkan kecurangan.
*   **Antrean di Loket dan Kantin:** Pemain sering kehabisan waktu sewa karena harus antre membayar lapangan atau membeli minum di kantin GOR.
*   **Pengalaman Olahraga Terpisah-pisah:** Belum ada satu ekosistem terpadu yang menggabungkan sewa lapangan, beli perlengkapan/minuman, dan mencari teman main (Mabar) dalam satu tempat.

Berdasarkan masalah-masalah inilah **Lunara** hadir sebagai solusi digitalisasi ekosistem olahraga modern.

---

## 2. Tujuan Platform (Apa yang Ingin Dicapai?)
Lunara bertujuan untuk **mendobrak batasan sistem konvensional** dan menciptakan ekosistem olahraga yang 100% digital, cerdas, dan transparan.
*   **Untuk GOR (B2B):** Memberikan sistem manajemen modern yang mencatat semua transaksi (lapangan & kantin) secara real-time dan otomatis.
*   **Untuk Pemain (B2C):** Memberikan kenyamanan *booking* lapangan seperti memesan tiket bioskop—bisa dari rumah, bayar dengan QRIS/Virtual Account, dan datang tinggal main.

---

## 3. Target Pengguna (Siapa Saja yang Menggunakannya?)
Aplikasi Lunara dirancang untuk **3 pilar pengguna** yang saling berkesinambungan:
1.  **Pelanggan (Sports Enthusiasts):** Orang-orang yang ingin berolahraga, menyewa lapangan, membeli perlengkapan/minuman, atau mencari teman mabar.
2.  **Admin GOR (Venue Owners):** Pemilik atau pengelola lapangan yang ingin mengatur jadwal, mengelola stok kantin, melakukan scan tiket masuk, dan memantau pendapatan harian.
3.  **Superadmin (Pihak Lunara):** Tim pengelola pusat (Lunara) yang bertugas mengawasi seluruh aktivitas, mendaftarkan mitra GOR baru, dan mengatur voucher promo secara global.

---

## 4. Nilai Ekonomi & Ergonomis
### 💰 Nilai Ekonomi (Keuntungan Finansial)
*   **Mencegah Kebocoran Dana:** Semua pembayaran menggunakan payment gateway (Midtrans). Dana langsung tercatat, tidak ada lagi uang tunai yang hilang atau tak tercatat.
*   **Meningkatkan Penjualan Kantin (Up-Selling):** Fitur *Click & Collect* membuat pelanggan cenderung membeli minum atau menyewa raket saat *checkout* lapangan (sebelum mereka kehausan).
*   **Efisiensi Karyawan:** GOR tidak perlu banyak penjaga loket. Satu admin bisa mengurus check-in (Scan QR) dan memberikan pesanan kantin sekaligus.

### 🤌 Nilai Ergonomis (Kenyamanan Penggunaan)
*   **Paperless & Cardless:** Pelanggan tidak perlu membawa struk kertas. Tiket berupa **QR Code** langsung muncul di HP dan masuk via WhatsApp.
*   **Jempol-Sentris (Thumb-Friendly):** Tombol-tombol utama (Pesan, Bayar, Scan) diletakkan di area yang mudah dijangkau oleh ibu jari pengguna *smartphone*.
*   **Waktu Olahraga Maksimal:** Karena check-in hanya butuh hitungan detik (tinggal scan), waktu sewa pelanggan tidak terbuang sia-sia di lobi.

---

## 5. Penilaian dari Segi UX (User Experience)
Dari sudut pandang *User Experience* (UX), Lunara dirancang dengan standar aplikasi kelas atas (Premium) dengan prinsip:
*   **Frictionless Checkout:** Proses dari memilih jadwal, menambahkan barang kantin (sewa raket/minuman), hingga pembayaran (QRIS) dibuat mengalir tanpa hambatan.
*   **Instant Feedback:** Setiap aksi mendapat respons yang jelas. Contoh: Pembayaran sukses akan memunculkan animasi tiket, notifikasi WhatsApp instan, dan label "Sukses".
*   **Estetika Premium:** UI/UX tidak terlihat kaku. Menggunakan efek *glassmorphism*, sudut melengkung (*rounded corners*), palet warna yang konsisten (Aksen Hijau Lunara), dan *Dark Mode* elegan khusus untuk halaman Superadmin/Admin agar mata tidak cepat lelah.
*   **Pencegahan Kesalahan (Error Prevention):** Sistem validasi cerdas mencegah jadwal bentrok atau pelanggan yang datang di luar jam/tanggal sewa.

---

## 6. Penjelasan Halaman per Halaman (Page Flow)

### 🧑 Sisi Pelanggan (Customer Area)
1.  **Home Page (Beranda):** Halaman selamat datang yang menampilkan spanduk promo, kategori olahraga, GOR yang paling sering dipesan, dan rekomendasi aktivitas terdekat.
2.  **Booking Page (Pilih Jadwal):** Halaman detail GOR tempat pelanggan bisa melihat foto lapangan, harga, lalu memilih **jam dan tanggal** yang masih tersedia (berubah warna jika sudah di-booking orang lain).
3.  **Checkout Page (Keranjang Pembayaran):** Halaman final sebelum membayar. Di sini pelanggan dapat menggunakan *voucher*, mengonfirmasi jadwal, dan secara praktis bisa **membeli minuman/snack (Kantin) atau menyewa alat** sekalian.
4.  **History Page (Riwayat Pesanan):** Tempat pelanggan melihat pesanan aktif, pesanan lalu, dan yang paling penting: **Menampilkan QR Code Tiket** untuk di-scan di lokasi.
5.  **Market Page / Store:** Jika pelanggan hanya ingin membeli barang olahraga (sepatu, jersey, dll) secara terpisah tanpa harus sewa lapangan.
6.  **Mabar Page:** Halaman komunitas (social hub) tempat pengguna bisa mencari pertandingan publik untuk ikut bergabung ("Mabar/Main Bareng").

### 👨‍💼 Sisi Admin (Pemilik GOR)
1.  **Dashboard Utama:** Menyajikan analitik visual pendapatan GOR, jumlah booking hari ini, dan grafik tren performa.
2.  **Scanner Tiket QR:** Fitur unggulan admin! Menggunakan kamera perangkat untuk melakukan *scan* pada HP pelanggan. Sistem akan langsung memvalidasi apakah tiket valid, sudah jamnya main, atau beda hari.
3.  **Manajemen Lapangan:** Tempat admin menambah atau mengedit data lapangan yang mereka miliki (beserta harganya).
4.  **Toko & Market:** Manajemen inventaris barang dan kantin. Admin dapat mengatur stok minuman, makanan, atau item sewaan (sepatu/raket).
5.  **Pesanan Kantin:** Halaman khusus untuk pesanan *Click & Collect*. Admin dapat melihat siapa yang membeli minum lewat aplikasi dan **menandai pesanan selesai** ketika minuman diberikan ke pelanggan di lokasi.

### 👑 Sisi Superadmin (Pengelola Utama Lunara)
1.  **Dashboard Superadmin:** Mode Gelap (Premium Dark) yang merangkum seluruh perputaran uang, jumlah pengguna aktif, dan total venue yang terdaftar di seluruh platform.
2.  **Manajemen Admin GOR:** Fitur untuk mendaftarkan mitra GOR baru ke dalam ekosistem Lunara.
3.  **Manajemen Voucher / Diskon:** Tempat pusat Lunara menyebar *voucher* promo (misal: "LUNARABARU20K") yang dapat digunakan oleh pelanggan saat checkout.

---
*Dokumen ini dirancang untuk dapat Anda baca secara berurutan dan digunakan sebagai panduan alur presentasi di depan audiens, investor, maupun mitra GOR.*
