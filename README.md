# Aplikasi Penjualan Barang

Aplikasi penjualan barang sederhana dengan fitur manajemen produk, transaksi penjualan, dan dashboard admin.

## Fitur Utama

- **Manajemen Produk** (Admin)
  - Tambah / Edit / Hapus produk
  - Field produk: id, sku (unik), nama, kategori, deskripsi, harga_jual, harga_beli (opsional), stok, gambar
  - Validasi: SKU unik; gambar hanya JPG/PNG, max 2MB

- **Transaksi Penjualan**
  - Form transaksi: pilih produk (search/autocomplete), masukkan kuantitas
  - Mengurangi stok otomatis saat transaksi disimpan
  - Nomor invoice otomatis (unik)

- **Pelanggan** (Opsional)
  - Menyimpan data pelanggan: id, nama, email, telepon, alamat
  - Transaksi dapat dikaitkan ke pelanggan

- **Login & Keamanan**
  - Login admin (email & password)
  - Password disimpan menggunakan password_hash()
  - Proteksi halaman admin dengan session

- **Dashboard Admin**
  - Ringkasan: total penjualan hari ini, total pendapatan, jumlah produk stok rendah
  - Daftar transaksi terakhir
  - Export data transaksi atau daftar produk ke CSV

- **Frontend (Catalog / Kasir)**
  - Halaman katalog produk responsif dengan pencarian & filter kategori
  - Halaman kasir/pos untuk transaksi cepat (mobile friendly)

## Persyaratan

- PHP 7.0 atau lebih tinggi
- MySQL 5.6 atau lebih tinggi
- Web server (Apache/Nginx)
- XAMPP (untuk development lokal)

## Instalasi

1. Ekstrak file aplikasi ke folder `htdocs` di XAMPP (misal: `C:/xampp/htdocs/aplikasi_penjualan`)

2. Buat database baru:
   - Buka phpMyAdmin (http://localhost/phpmyadmin)
   - Buat database baru dengan nama `penjualan_db`
   - Import file `install.sql` ke database tersebut

3. Konfigurasi koneksi database:
   - Buka file `koneksi.php`
   - Sesuaikan konfigurasi database jika perlu (default sudah untuk XAMPP)

4. Buat folder untuk upload gambar:
   - Buat folder `assets/uploads/products/` di dalam aplikasi
   - Berikan permission write ke folder tersebut (chmod 755)

5. Akses aplikasi:
   - Halaman depan/katalog: http://localhost/aplikasi_penjualan/
   - Login admin: http://localhost/aplikasi_penjualan/admin_login.php
   - Default login: email = admin@example.com, password = password

## Struktur Database

Aplikasi ini menggunakan tabel-tabel berikut:
- `admins` - Data administrator
- `categories` - Kategori produk
- `products` - Data produk
- `customers` - Data pelanggan (opsional)
- `sales` - Data transaksi penjualan
- `sale_items` - Detail item transaksi

## Catatan

- Aplikasi ini dirancang untuk berjalan di localhost dengan XAMPP
- Untuk production, pastikan untuk mengubah kredensial database dan meningkatkan keamanan
- Folder `assets/uploads/products/` memerlukan permission write untuk mengupload gambar produk