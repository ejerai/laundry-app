# Laundry management with reward point

Aplikasi web manajemen laundry berbasis PHP dan MySQL, tanpa framework. Dibuat untuk berjalan di lingkungan lokal menggunakan XAMPP atau yang ingin mencoba lebih dalam bisa juga test menggunakan database gratis dari Supabase.

### Database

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

### Customer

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

### Admin

- Dashboard dengan statistik dan grafik transaksi
- Manajemen pesanan: maju status pengerjaan, tandai lunas cash
- Manajemen daftar harga layanan
- Daftar member dan riwayat transaksi tiap member
- Baca dan balas feedback pelanggan

---

## Tech Stack

| Stack | Kegunaan |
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
