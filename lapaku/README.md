# Lapaku — E-Commerce PHP + MySQL

Toko online lengkap terinspirasi TikTok Shop, Shopee, Tokopedia, Blibli, dan Lazada.

## Cara install (XAMPP / Laragon)
1. Salin folder `lapaku` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Buka phpMyAdmin → tab **Import** → pilih `database.sql` → Go.
   (atau via terminal: `mysql -u root -p < database.sql`)
3. Sesuaikan `DB_USER` / `DB_PASS` di `config.php` bila perlu.
4. Buka `http://localhost/lapaku/`

Butuh PHP 8.1+ dan MySQL 5.7+ / MariaDB 10.3+.

## Akun demo
| Peran   | Username | Password | Email (juga bisa untuk login) |
|---------|----------|----------|-------------------------------|
| Admin   | admin    | admin123 | admin@lapaku.id               |
| Pembeli | user     | user123  | budi@mail.com                 |

Sudah terlanjur import `database.sql` versi lama? Jalankan `update_username.sql` saja, data lain tidak hilang.

Voucher contoh: `BARU50`, `ONGKIRFREE`, `PAYDAY12`.

## Fitur
**Pembeli:** daftar dengan username, masuk pakai username atau email, ganti username/email di profil, ganti/lupa password, katalog + kategori, pencarian dengan saran otomatis,
urutkan (terlaris/harga/rating), Flash Sale + hitung mundur, banner voucher, detail produk, rating & ulasan
(hanya setelah pesanan selesai), keranjang (tambah tanpa reload), checkout dengan data penerima otomatis dari profil,
pilihan kurir & pembayaran, voucher, halaman pembayaran + batas waktu 24 jam, daftar pesanan per status,
lacak pesanan (stepper + timeline + resi), konfirmasi pesanan diterima.

**Admin:** dashboard (grafik 14 hari, status pesanan, terlaris, stok menipis), produk & stok (tambah/ubah/hapus,
upload gambar, ± stok cepat, arsip), pesanan (ubah status, resi otomatis, catatan tracking, batal = stok kembali),
pengguna (tambah, aktif/nonaktif, ubah peran, reset password), promosi (voucher + banner, diskon massal per kategori),
laporan penjualan (filter tanggal, per hari/produk/metode bayar, unduh CSV, cetak).

## Struktur
```
config.php          koneksi DB + helper
database.sql        skema + data contoh
partials/           header & footer toko
assets/             style.css (responsif), app.js
admin/              panel admin
uploads/            gambar produk yang diunggah
```

## Catatan produksi
- Pembayaran masih **simulasi** (tombol "Saya sudah bayar"). Untuk real, integrasikan Midtrans/Xendit dan ubah status
  `paid` lewat callback/webhook mereka.
- Lupa password memverifikasi email + nomor HP. Untuk produksi, ganti dengan OTP email/WhatsApp.
- Password data contoh disimpan sebagai `PLAIN:...` dan otomatis di-hash bcrypt saat login pertama.
