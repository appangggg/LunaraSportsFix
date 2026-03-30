# 🎨 Laporan Dokumentasi Komprehensif UI/UX Aplikasi Lunara Sports

**Peran:** Lead UI/UX Researcher & Technical Documenter
**Konteks Dokumen:** Panduan lengkap mengenai rancangan antarmuka (UI), pengalaman pengguna (UX), aksesibilitas, *visual hierarchy*, dan *user flow* untuk seluruh halaman pada platform Lunara Sports (Frontend React & Backend Laravel). Dokumen ini ditujukan sebagai referensi presentasi portofolio UI/UX yang menonjolkan aspek *problem-solving* dan keputusan desain (design decisions).

---

## 📱 BAGIAN 1: HALAMAN AUTENTIKASI & ONBOARDING

### 1. Landing Page (Welcome Screen)
* **Route / URL:** `/welcome`
* **Tujuan Fungsional:** Sebagai gerbang pertama (Onboarding) bagi pengguna baru untuk memahami secara cepat apa itu Lunara Sports sebelum masuk ke dalam aplikasi. Tidak ada panggilan API kompleks di halaman ini.
* **Komponen UI Utama:** 
  * Hero Section dengan tipografi *bold* dan *tagline* "Digitalisasi GOR".
  * Tombol CTA (Call to Action) utama "Masuk / Daftar".
  * Elemen visual *Glassmorphism* sebagai background.
* **Analisis UI/UX & Accessibility:**
  * **Visual Hierarchy:** Sangat kuat pada *Headline* utama dan tombol CTA. Fokus pengguna langsung diarahkan ke tombol login/register berkat penggunaan kontras warna yang tinggi (biasanya warna *emerald green* khas Lunara melawan background gelap/putih).
  * **Whitespace:** Penggunaan *negative space* yang luas memberikan kesan lapang, modern, dan tidak mengintimidasi pengguna baru.
  * **Accessibility:** Ukuran font judul sangat besar (H1 jelas), mudah dibaca. Tombol CTA memiliki *touch target* berukuran minimal 48x48px, sangat ramah untuk pengguna *mobile* (jempol-sentris).
* **User Flow Interaksi:** Buka URL `/welcome` ➔ Membaca *value proposition* ➔ Klik tombol CTA ➔ Diarahkan ke halaman `/login`.

### 2. Login Page
* **Route / URL:** `/login`
* **Tujuan Fungsional:** Mengautentikasi pengguna terdaftar. Terhubung dengan endpoint backend `POST /api/login` (atau OAuth `GET /api/auth/google`).
* **Komponen UI Utama:**
  * Form input Email dan Password.
  * Tombol "Masuk" dan tombol alternatif "Masuk dengan Google" (SSO).
  * Link navigasi "Lupa Password" & "Daftar Akun".
* **Analisis UI/UX & Accessibility:**
  * **Error Prevention:** Form dilengkapi validasi *real-time*. Jika email tidak valid, tombol *submit* dapat dinonaktifkan sementara atau memberikan *border* merah dan teks peringatan (inline error).
  * **Feedback Visual:** Saat tombol ditekan, muncul *state* *loading* (spinner) dan tombol di-*disable* agar pengguna tidak menekan dua kali (mencegah *double-request* ke API). Jika gagal, sistem menampilkan *Toast Notification* (warna merah muda/merah) di sudut kanan/atas.
  * **UX SSO:** Menyediakan tombol Google Login sangat memangkas friksi (frictionless login), meningkatkan rasio konversi pendaftaran.
* **User Flow Interaksi:** Masuk halaman ➔ Input kredensial ➔ Klik "Masuk" ➔ Loading ➔ Jika berhasil, *redirect* ke `/` (Home) dengan token JWT tersimpan.

### 3. Register Page & OTP Page
* **Route / URL:** `/register` dan `/verify-otp`
* **Tujuan Fungsional:** Pendaftaran akun baru (`POST /api/register`) dan verifikasi email via kode OTP (`POST /api/verify-otp`).
* **Komponen UI Utama:**
  * Register: Form (Nama, Email, Password, Konfirmasi Password).
  * OTP: Input field khusus 6 digit OTP.
* **Analisis UI/UX & Accessibility:**
  * **Chunking Information:** Memisahkan proses pendaftaran dan verifikasi ke dua halaman berbeda mengurangi beban kognitif (cognitive load). Pengguna tidak merasa form terlalu panjang.
  * **Input OTP UX:** Pada halaman OTP, kotak input dibuat terpisah (biasanya 4-6 kotak). Secara UX, ini memberikan kejelasan visual. Fitur *auto-focus* ke kotak berikutnya saat satu angka diketik sangat direkomendasikan untuk pengalaman yang *seamless*.
  * **Feedback Visual:** Hitung mundur (countdown) waktu *resend* OTP mencegah pengguna mengirim request SMS/Email bertubi-tubi (mencegah *spamming* ke server backend).
* **User Flow Interaksi:** Input data diri ➔ Klik Daftar ➔ Terima Email OTP ➔ Redirect ke `/verify-otp` ➔ Input 6 angka OTP ➔ Akun aktif ➔ Redirect ke `/login`.

---

## 🏟️ BAGIAN 2: EKSPLORASI & PEMESANAN (CUSTOMER AREA)

### 4. Home Page (Beranda User)
* **Route / URL:** `/`
* **Tujuan Fungsional:** Pusat navigasi utama pengguna yang sudah login. Menampilkan GOR populer, promo, dan kategori olahraga. Endpoint terkait: `GET /api/venues`, `GET /api/promos`.
* **Komponen UI Utama:**
  * Navbar atas (Notifikasi & Profil).
  * Banner Promo Carousel (Geser horizontal).
  * Kategori Olahraga (Icon Futsal, Badminton, Basket, dll).
  * Horizontal Scroll List untuk "Venue Populer".
  * Bottom Navigation Bar (Khusus mode mobile).
* **Analisis UI/UX & Accessibility:**
  * **Layout (Mobile-First):** Tata letak dirancang untuk *scrolling* vertikal dengan elemen-elemen horizontal (carousel) di dalamnya. Ini adalah pola mental yang sangat familiar (seperti Gojek/Grab), sehingga pengguna tidak perlu belajar cara menggunakannya (*zero learning curve*).
  * **Visual Hierarchy:** Banner promo memiliki bobot visual terbesar untuk menarik klik (mendorong konversi/penjualan).
  * **Accessibility (Kontras & Iconography):** Penggunaan ikon vektor tajam dipadu dengan teks deskriptif ("Badminton", "Futsal") memastikan pengguna buta huruf parsial atau pengguna dengan layar kecil tetap memahami fungsi tombol.
* **User Flow Interaksi:** Scroll beranda ➔ Klik kategori olahraga atau langsung klik salah satu *Venue Card* ➔ Redirect ke halaman detail venue/booking.

### 5. Booking Page (Pilih Jadwal Lapangan)
* **Route / URL:** `/booking` (atau terintegrasi modal/halaman detail)
* **Tujuan Fungsional:** Melihat detail lapangan di suatu GOR dan mengecek ketersediaan jam. Endpoint: `GET /api/venues/{id}`, `GET /api/courts`, `GET /api/bookings/check-availability`.
* **Komponen UI Utama:**
  * Galeri Foto Venue (Header).
  * Kalender Tanggal (Date Picker, biasanya model *horizontal scroll* 7 hari ke depan).
  * Grid Jam (Time Slots) berbentuk *chips/buttons*.
* **Analisis UI/UX & Accessibility:**
  * **Feedback Ketersediaan (Color Coding):** Jam yang sudah dibooking (*booked*) direpresentasikan dengan warna abu-abu / pudar dan tombolnya *disabled* (tidak bisa diklik). Jam yang tersedia memiliki warna cerah (putih/outline hijau), dan saat dipilih (*selected*) berubah menjadi hijau solid/gelap. Ini adalah penerapan *Affordance* dan *Signifiers* yang sempurna.
  * **Error Prevention:** Tidak mengizinkan pengguna memilih jam yang sudah berlalu (past time) pada hari ini.
  * **Sticky Bottom CTA:** Tombol "Lanjut ke Pembayaran" melayang (*sticky*) di bagian bawah layar beserta total harga. Pengguna tidak perlu men-*scroll* kembali ke atas.
* **User Flow Interaksi:** Pilih tanggal ➔ Klik blok jam yang tersedia (bisa lebih dari satu) ➔ Lihat total harga di bawah ➔ Klik "Pesan" ➔ Lanjut ke Checkout.

### 6. Checkout Page (Ringkasan & Integrasi Kantin)
* **Route / URL:** `/checkout`
* **Tujuan Fungsional:** Validasi pesanan akhir, penawaran *add-ons* (Kantin/Rental), dan pembayaran. Terintegrasi erat dengan endpoint: `POST /api/bookings`, `POST /api/orders` (Midtrans Token generation).
* **Komponen UI Utama:**
  * Kartu Ringkasan (Nama GOR, Lapangan, Tanggal, Jam).
  * Sesi "Tambah Barang / Sewa" (Cross-selling produk kantin).
  * Form Input Voucher.
  * Detail Tagihan (Subtotal, Diskon, Biaya Admin, Total Akhir).
  * Tombol "Bayar Sekarang".
* **Analisis UI/UX & Accessibility:**
  * **UX Cross-Selling yang Halus:** Menawarkan air mineral atau sewa sepatu *sebelum* tombol bayar sangat cerdik secara ekonomi. Desainnya dibuat tidak mengganggu (non-intrusive)—hanya tombol `+` kecil yang jika diklik akan langsung menambahkan harga ke Detail Tagihan tanpa perlu pindah halaman.
  * **Trust & Security Visuals:** Menambahkan ikon "Pembayaran Aman" atau logo metode pembayaran (QRIS, GoPay, BCA) menumbuhkan rasa percaya (*trust*) pengguna saat akan mengeluarkan uang.
* **User Flow Interaksi:** Review ringkasan jadwal ➔ (Opsional) klik `+` tambah air minum ➔ Lihat total ➔ Klik "Bayar" ➔ Muncul modal/popup Midtrans (Snap) ➔ Selesaikan bayar ➔ Redirect ke History.

---

## 🛒 BAGIAN 3: TOKO, KOMUNITAS & PROFIL

### 7. Market Page & Store Page
* **Route / URL:** `/market` dan `/store`
* **Tujuan Fungsional:** Melihat daftar barang yang dijual GOR secara umum (Market) atau khusus perlengkapan/jersey (Store). Endpoint: `GET /api/products`.
* **Komponen UI Utama:**
  * Filter Kategori (Minuman, Makanan, Raket).
  * Product Grid (Kartu produk dengan foto, harga, stok).
  * Keranjang / Floating Action Button.
* **Analisis UI/UX & Accessibility:**
  * **Scannability:** Penggunaan pola "Grid" (2 kolom di mobile) sangat optimal untuk gambar produk. Pengguna dapat men-scan banyak opsi dengan cepat.
  * **Visual Kontras untuk Status:** Jika stok habis, gambar produk diberikan efek *grayscale* dan teks "Habis" yang tebal.
* **User Flow Interaksi:** Pilih produk ➔ Masukkan ke keranjang ➔ Checkout produk kantin.

### 8. Mabar Page (Main Bareng)
* **Route / URL:** `/mabar`
* **Tujuan Fungsional:** Forum / papan pengumuman untuk orang yang mencari lawan latih tanding atau teman main. Endpoint: `GET /api/mabar`, `POST /api/mabar/join`.
* **Komponen UI Utama:**
  * List Kartu Pertandingan (Mabar Card) berisi: Nama Host, Level Kemampuan (Beginner/Pro), Kuota Pemain (misal: 3/4 orang), Tanggal & Lokasi.
  * Tombol "Gabung / Join".
* **Analisis UI/UX & Accessibility:**
  * **Social Proof & Urgency:** Indikator kuota seperti bar progress (progress bar merah jika hampir penuh) menstimulasi keputusan cepat pengguna.
  * **Visual Labeling:** Menggunakan *badges* berwarna untuk membedakan "Level Skill". (Hijau untuk Santai/Pemula, Merah/Hitam untuk Turnamen/Pro).
* **User Flow Interaksi:** Scroll daftar mabar ➔ Cek detail (lokasi, level) ➔ Klik Join ➔ Konfirmasi.

### 9. History Page (Riwayat Pesanan & Tiket)
* **Route / URL:** `/history`
* **Tujuan Fungsional:** Menyimpan semua pesanan (Aktif & Selesai). Di sinilah pengguna mendapatkan QR Code untuk *check-in*. Endpoint: `GET /api/bookings/history`.
* **Komponen UI Utama:**
  * Tab navigasi: "Aktif" | "Selesai" | "Dibatalkan".
  * Kartu Pesanan dengan Badge Status.
  * **QR Code Display (Sangat Krusial).**
* **Analisis UI/UX & Accessibility:**
  * **Pemisahan Konteks (Tabbed Interface):** Membagi riwayat menjadi tab mencegah layar terlihat berantakan. Pengguna hanya peduli pada tab "Aktif" saat mereka tiba di lokasi.
  * **Aksesibilitas Tiket Cepat:** Desain tiket menampilkan ID Pesanan besar dan QR Code dengan kontras sangat tinggi (Hitam putih murni) agar mudah dipindai oleh kamera HP Admin GOR dalam kondisi pencahayaan apapun.
* **User Flow Interaksi:** Buka `/history` ➔ Tab "Aktif" ➔ Klik pesanan hari ini ➔ Layar HP diarahkan ke Admin untuk di-scan QR-nya.

### 10. Profile & Settings & Notifications
* **Route / URL:** `/profile`, `/settings`, `/notifications`
* **Tujuan Fungsional:** Manajemen akun, ubah kata sandi, preferensi UI, dan melihat riwayat notifikasi. Endpoint: `GET /api/user`, `PUT /api/user/update`.
* **Komponen UI Utama:**
  * Avatar & Info Dasar.
  * List menu gaya iOS (Settings List).
  * Log Notifikasi.
* **Analisis UI/UX & Accessibility:**
  * **Clean and Standardized:** Tata letak menggunakan *list view* standar. Teks dibaca dari kiri, dan ikon panah chevron `>` di kanan mengindikasikan bahwa baris tersebut dapat diklik.
  * **UX Redundancy (Safe Logout):** Tombol Logout diberi warna kontras yang memperingatkan bahaya (Merah) dan memiliki dialog konfirmasi ulang (*"Yakin ingin keluar?"*) untuk mencegah *accidental tap* (kesalahan klik).

---

## 👨‍💼 BAGIAN 4: DASHBOARD MANAJEMEN (ADMIN & SUPERADMIN)

### 11. Admin Dashboard (Dashboard Pemilik/Penjaga GOR)
* **Route / URL:** `/admin/dashboard`
* **Tujuan Fungsional:** Pusat kontrol bagi penjaga/pemilik GOR untuk operasional harian. Mengelola check-in, pesanan kantin, dan lapangan. Endpoint: `/api/admin/verify-ticket`, `/api/admin/orders`, `/api/admin/courts`, `/api/admin/revenue`.
* **Komponen UI Utama (Multi-tab):**
  * **Sidebar (Kiri):** Menu Navigasi (Scanner, Manajemen Lapangan, Toko, Pesanan Kantin).
  * **Tab Ringkasan (Dashboard):** Kartu metrik pendapatan (Total Uang, Jumlah Booking).
  * **Tab Scanner:** Integrasi kamera via WebRTC untuk scan barcode pelanggan.
  * **Tab Manajemen Venue:** Tabel CRUD (Create, Read, Update, Delete) lapangan.
  * **Tab Pesanan Kantin:** Tabel status "Click & Collect" untuk minuman.
* **Analisis UI/UX & Accessibility:**
  * **Dark Mode Aesthetics:** Sidebar menggunakan tema gelap (Dark Theme) dengan aksen *emerald/hijau*. Ini sangat membantu mengurangi *eye-strain* (mata lelah) bagi staf admin yang menatap layar berjam-jam di dalam ruangan GOR yang mungkin remang-remang.
  * **Kejelasan Tindakan (Clear Call to Actions):** Tombol-tombol aksi utama seperti "Tandai Selesai" atau "Izinkan Masuk" (setelah scan tiket valid) menggunakan warna solid dengan bayangan tegas (drop shadow).
  * **UX Scanner (Kritis):** Halaman Scanner memberikan umpan balik (feedback) seketika. Jika QR Valid, layar berkedip hijau, membunyikan suara (opsional), dan menampilkan data. Jika tiket kedaluwarsa atau salah tanggal, layar berkedip merah dengan pesan error yang jelas dan terbaca dari jarak agak jauh.
* **User Flow Interaksi (Contoh Scanner):** Buka tab Scanner ➔ Arahkan ke HP Pelanggan ➔ Sistem otomatis mendeteksi (tanpa klik tombol) ➔ Muncul popup "Valid!" ➔ Admin klik "Izinkan Masuk" ➔ Pintu/Gilir lapangan diserahkan.

### 12. SuperAdmin Dashboard (Pusat Kendali Platform Lunara)
* **Route / URL:** `/superadmin/dashboard`
* **Tujuan Fungsional:** Untuk tim internal Lunara. Melihat makro-data seluruh platform. Mengatur GOR baru, memantau *revenue share*, dan voucher global. Endpoint: `/api/superadmin/analytics`, `/api/superadmin/venues`, dll.
* **Komponen UI Utama:**
  * Grafik/Chart Statistik Global (Garis & Batang).
  * Tabel Data Mitra Venue.
  * Tombol persetujuan pendaftaran mitra (Approve / Reject).
* **Analisis UI/UX & Accessibility:**
  * **Data Visualization (Visualisasi Data):** Layout difokuskan pada keterbacaan data numerik. Angka-angka total revenue menggunakan ukuran font raksasa agar langsung terserap di otak.
  * **Density Management (Manajemen Kepadatan):** Karena banyak data berbentuk tabel, UI menggunakan garis batas (border) tipis berwarna abu-abu muda (`#EEEEEE`) dan efek zebra (belang-belang tipis tiap baris) agar mata tidak "tersesat" saat membaca baris panjang dari ujung kiri ke kanan layar monitor PC.
  * **Modals untuk Destructive Action:** Setiap aksi yang berdampak besar (misal: "Hapus Venue" atau "Blokir Admin") dilindungi dengan modal popup dan tombol konfirmasi wajib.

---

### 📝 Ringkasan Kesimpulan UI/UX Lunara Sports
Secara keseluruhan, rancangan sistem Lunara berhasil memadukan dua sisi mata uang pengalaman pengguna:
1. **Di sisi pengguna akhir (End-User):** Desain dibuat se-*playful* namun semudah mungkin seperti aplikasi pemesanan tiket bioskop modern. *Frictionless*, estetis, jari-sentris (*thumb-friendly*), dan reaktif terhadap setiap sentuhan.
2. **Di sisi manajemen (Admin/B2B):** Desain memprioritaskan efisiensi, utilitas fungsional tinggi, keamanan operasional (tidak ada *miss-click*), dan *dashboard* analitik yang jernih secara visual. Penggunaan warna gelap memberikan kesan eksklusif dan mengurangi kelelahan visual (*visual fatigue*).

*(Dokumen ini di-_generate_ berdasarkan bedah struktur kode Frontend berbasis React & arsitektur Backend Laravel)*
