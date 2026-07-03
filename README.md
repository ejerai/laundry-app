# Alle Laundry Palapa

Aplikasi web manajemen laundry berbasis PHP dan MySQL, tanpa framework. Dibuat untuk berjalan di lingkungan lokal menggunakan XAMPP atau yang ingin mencoba lebih dalam bisa juga test menggunakan database gratis dari Supabase.

---

## Daftar Isi

- [Kebutuhan Sistem](#kebutuhan-sistem)
- [Cara Instalasi di XAMPP](#cara-instalasi-di-xampp)
- [Konfigurasi](#konfigurasi)
- [Akun Bawaan](#akun-bawaan)
- [Alur Penggunaan](#alur-penggunaan)
- [Fitur Lengkap](#fitur-lengkap)
- [Struktur Folder](#struktur-folder)
- [Teknologi yang Digunakan](#teknologi-yang-digunakan)

---

## Kebutuhan Sistem

- XAMPP (versi apapun yang menyertakan PHP 8.0 ke atas dan MySQL/MariaDB)
- Browser modern (Chrome, Firefox, Edge)
- Koneksi internet saat pertama kali membuka halaman (untuk memuat ikon Lucide dan font dari CDN)

---

## Cara Instalasi di XAMPP

### Langkah 1 — Salin folder ke htdocs

Ekstrak file zip atau salin folder `alle-laundry` ke dalam direktori htdocs milik XAMPP:

```
C:\xampp\htdocs\alle-laundry\
```

Setelah disalin, struktur foldernya akan terlihat seperti ini:

```
alle-laundry/
├── admin/
├── assets/
├── config/
│   ├── db.php          <- konfigurasi koneksi database
│   └── midtrans.php    <- konfigurasi payment gateway
├── dashboard/
├── includes/
├── index.php           <- halaman utama (landing page)
├── login.php
├── register.php
├── admin_login.php
├── logout.php
├── install.php         <- jalankan ini pertama kali
├── midtrans_notify.php
└── README.md
```

### Langkah 2 — Nyalakan XAMPP

Buka XAMPP Control Panel, lalu klik Start pada:
- Apache
- MySQL

Pastikan keduanya berstatus hijau (Running) sebelum melanjutkan.

### Langkah 3 — Jalankan installer

Buka browser dan akses alamat berikut:

```
http://localhost/alle-laundry/install.php
```

Installer akan otomatis:
- Membuat database bernama `alle_laundry`
- Membuat semua tabel yang dibutuhkan
- Mengisi data awal (layanan laundry, voucher, akun demo)

Jika berhasil, halaman akan menampilkan tanda centang hijau di setiap langkahnya dan pesan "Instalasi selesai" di bagian bawah.

Jika database `alle_laundry` sudah pernah dibuat sebelumnya (misalnya dari versi lama aplikasi ini), installer tetap aman dijalankan ulang karena menggunakan perintah `IF NOT EXISTS` dan `ALTER TABLE` yang hanya menambah kolom baru tanpa menghapus data lama.

### Langkah 4 — Mulai menggunakan

Setelah installer selesai, hapus atau amankan file `install.php` agar tidak dijalankan orang lain. Kemudian buka salah satu alamat berikut:

| Halaman | Alamat |
|---|---|
| Landing Page | http://localhost/alle-laundry/ |
| Login Pelanggan | http://localhost/alle-laundry/login.php |
| Daftar Akun Baru | http://localhost/alle-laundry/register.php |
| Login Admin | http://localhost/alle-laundry/admin_login.php |

---

## Konfigurasi

### Koneksi Database

Buka file `config/db.php` dan sesuaikan jika XAMPP kamu menggunakan pengaturan yang berbeda:

```php
const DB_HOST = '127.0.0.1';
const DB_NAME = 'alle_laundry';
const DB_USER = 'root';
const DB_PASS = '';        // XAMPP default: password kosong
```

Untuk instalasi XAMPP standar, pengaturan ini tidak perlu diubah.

### Payment Gateway (Midtrans)

Aplikasi ini menggunakan Midtrans sebagai payment gateway untuk pembayaran online. Konfigurasinya ada di `config/midtrans.php`.

Secara default, aplikasi sudah dikonfigurasi menggunakan mode Sandbox (uji coba) sehingga tidak ada transaksi uang sungguhan. Untuk menggunakan mode Production (uang sungguhan), ubah nilai berikut:

```php
define('MIDTRANS_IS_PRODUCTION', false);   // ubah ke true untuk production
define('MIDTRANS_CLIENT_KEY', 'isi-dengan-client-key-anda');
define('MIDTRANS_SERVER_KEY', 'isi-dengan-server-key-anda');
```

Client Key dan Server Key bisa didapatkan setelah mendaftar di https://midtrans.com dan membuat akun merchant.

Untuk penggunaan lokal dan demonstrasi, konfigurasi Sandbox yang sudah ada bisa langsung dipakai.

---

## Akun Bawaan

Installer membuat tiga akun secara otomatis untuk keperluan demonstrasi:

| Peran | Email | Password |
|---|---|---|
| Pelanggan | ezra@gmail.com | ezra123 |
| Admin | admin@allelaundry.com | admin123 |
| Staff | staff@allelaundry.com | staff123 |

Akun pelanggan dapat digunakan untuk mencoba seluruh alur pemesanan. Akun admin dan staff memiliki akses ke dashboard manajemen.

---

## Alur Penggunaan

### Alur Pelanggan

1. Daftar akun baru di halaman Register, atau login menggunakan akun demo pelanggan
2. Dari Dashboard, klik tombol "Buat Pesanan"
3. Pilih jenis layanan (Laundry Kiloan, Laundry Satuan, atau Dry Cleaning)
4. Isi estimasi berat atau jumlah, pilih jenis pengiriman (Datang ke Toko atau Antar-Jemput)
5. Jika memiliki voucher reward point, pilih voucher yang ingin digunakan. Sistem akan langsung menampilkan perhitungan diskon secara real-time
6. Klik "Pesan dan Bayar":
   - Pilih "Bayar Sekarang" untuk membayar langsung via Midtrans (transfer bank, QRIS, e-wallet, dll)
   - Pilih "Bayar Nanti" untuk membayar tunai di toko saat pengambilan. Laundry tetap diproses walau belum dibayar
7. Pantau status pengerjaan di halaman Riwayat Transaksi secara real-time
8. Setelah laundry selesai dan lunas, poin reward otomatis masuk ke akun

### Alur Admin

1. Login ke dashboard admin melalui http://localhost/alle-laundry/admin_login.php
2. Dashboard menampilkan statistik pesanan, pendapatan hari ini, dan grafik transaksi
3. Buka menu "Pesanan" untuk melihat semua pesanan yang masuk
4. Untuk pesanan yang sudah dibayar, klik tombol di kolom Aksi untuk memajukan status pengerjaan (Diterima, Sedang Dicuci, Siap Diambil, Selesai)
5. Untuk pesanan "Bayar Nanti", admin tetap bisa memajukan status pengerjaan seperti biasa tanpa menunggu pembayaran
6. Setelah laundry selesai dan pelanggan membayar tunai di toko, klik tombol "Tandai Lunas (Cash)". Sistem otomatis memberikan poin reward ke pelanggan
7. Menu "Daftar Harga" untuk mengatur harga layanan
8. Menu "Member" untuk melihat daftar pelanggan terdaftar
9. Menu "Feedback" untuk membaca dan membalas ulasan dari pelanggan

### Sistem Reward Point

Pelanggan mendapatkan poin berdasarkan akumulasi total belanja sepanjang waktu, bukan per transaksi. Setiap total belanja mencapai kelipatan Rp100.000, pelanggan mendapat 1 poin.

Contoh: pelanggan belanja Rp60.000 lalu belanja lagi Rp70.000 (total kumulatif jadi Rp130.000). Karena sudah melewati kelipatan Rp100.000 pertama, pelanggan mendapat 1 poin.

Poin dapat ditukarkan dengan voucher diskon melalui menu "Reward Point" di dashboard pelanggan.

Tingkatan (tier) pelanggan berdasarkan total poin yang dimiliki:

| Tier | Syarat Poin |
|---|---|
| New Member | 0 - 499 poin |
| Silver | 500 - 999 poin |
| Gold | 1.000 - 4.999 poin |
| Platinum | 5.000 poin ke atas |

### Voucher Diskon

Poin yang terkumpul dapat ditukarkan menjadi voucher diskon melalui menu "Reward Point". Voucher yang sudah ditukar akan muncul di menu "Voucher Saya" dan dapat digunakan saat membuat pesanan baru.

Jenis voucher yang tersedia secara default:

| Voucher | Diskon | Harga Poin |
|---|---|---|
| Diskon 30% | 30% (maksimal Rp20.000) | 300 poin |
| Cuci 5kg Gratis | Potongan Rp35.000 | 500 poin |
| Setrika Gratis | Potongan Rp10.000 | 150 poin |
| Diskon 50% Dry Clean | 50% (maksimal Rp50.000) | 400 poin |

Daftar voucher dan harga poinnya dapat diubah oleh admin melalui database.

---

## Fitur Lengkap

### Sisi Pelanggan

- Landing page dengan informasi layanan dan harga
- Registrasi dan login akun pelanggan
- Dashboard ringkasan pesanan aktif dan poin
- Buat pesanan baru dengan pilihan layanan, pengiriman, dan voucher diskon
- Kalkulasi harga real-time saat memilih layanan, jumlah, dan voucher
- Pilihan bayar sekarang (online via Midtrans) atau bayar nanti (tunai di toko)
- Tracking status pengerjaan real-time di halaman Riwayat Transaksi
- Sistem reward point berbasis akumulasi belanja
- Penukaran poin menjadi voucher diskon
- Halaman profil dan edit data diri
- Formulir feedback dan rating bintang untuk setiap pesanan

### Sisi Admin

- Dashboard dengan statistik dan grafik transaksi
- Manajemen pesanan: maju status pengerjaan, tandai lunas cash
- Manajemen daftar harga layanan
- Daftar member dan riwayat transaksi tiap member
- Baca dan balas feedback pelanggan

---

## Struktur Folder

```
alle-laundry/
├── admin/
│   ├── index.php           <- dashboard admin
│   ├── orders.php          <- manajemen pesanan
│   ├── advance.php         <- aksi maju status pengerjaan
│   ├── mark_paid.php       <- aksi tandai lunas cash
│   ├── prices.php          <- manajemen harga layanan
│   ├── members.php         <- daftar pelanggan
│   └── feedback.php        <- manajemen feedback
├── assets/
│   └── css/
│       └── style.css       <- stylesheet utama
├── config/
│   ├── db.php              <- koneksi database
│   └── midtrans.php        <- konfigurasi payment gateway
├── dashboard/
│   ├── index.php           <- dashboard pelanggan
│   ├── order.php           <- form buat pesanan
│   ├── transactions.php    <- riwayat dan tracking pesanan
│   ├── payment_finish.php  <- halaman setelah pembayaran
│   ├── rewards.php         <- tukar poin ke voucher
│   ├── vouchers.php        <- daftar voucher aktif milik pelanggan
│   ├── profile.php         <- edit profil
│   └── feedback.php        <- form feedback pelanggan
├── includes/
│   ├── functions.php       <- fungsi-fungsi bantu global
│   ├── auth.php            <- helper autentikasi dan session
│   ├── cust_top.php        <- header layout pelanggan
│   ├── cust_bottom.php     <- footer layout pelanggan
│   ├── admin_top.php       <- header layout admin
│   └── admin_bottom.php    <- footer layout admin
├── index.php               <- landing page
├── login.php               <- login pelanggan
├── register.php            <- registrasi pelanggan
├── admin_login.php         <- login admin
├── logout.php              <- logout
├── install.php             <- installer database (jalankan sekali)
└── midtrans_notify.php     <- webhook callback dari Midtrans
```

---

## Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| PHP 8.0+ | Backend, logika bisnis, koneksi database |
| MySQL / MariaDB | Penyimpanan data (via XAMPP) |
| PDO | Koneksi database yang aman (mencegah SQL injection) |
| HTML5 + CSS3 | Tampilan antarmuka |
| JavaScript (vanilla) | Kalkulasi harga real-time, interaksi form |
| Chart.js | Grafik transaksi di dashboard admin |
| Lucide Icons | Ikon antarmuka (dimuat dari CDN) |
| Midtrans Snap | Payment gateway untuk pembayaran online |

Aplikasi ini tidak menggunakan framework PHP (seperti Laravel atau CodeIgniter) sehingga cocok dipelajari oleh pemula yang ingin memahami cara kerja PHP secara langsung.
