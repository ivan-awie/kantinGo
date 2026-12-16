KANTINGO - PANDUAN DEPLOYMENT SHARED HOSTING
=============================================

PERSYARATAN
- PHP 8.1 atau lebih baru (disarankan PHP 8.2/8.3).
- Ekstensi PHP: PDO, PDO_MySQL, cURL, mbstring, fileinfo, json, OpenSSL.
- MySQL 5.7+ atau MariaDB yang kompatibel.
- Apache dengan .htaccess (mod_rewrite tidak wajib untuk routing saat ini).

LANGKAH HOSTING
1. Di panel hosting, pilih versi PHP 8.1+ dan aktifkan ekstensi PDO_MySQL, cURL,
   mbstring, fileinfo, dan OpenSSL.
2. Buat database MySQL dan user database melalui menu MySQL Databases.
   Tambahkan user ke database dengan hak akses yang diperlukan.
3. Buka phpMyAdmin, pilih database yang baru dibuat, lalu import:
   database/kantingo_db.sql
   File SQL ini tidak membuat database otomatis karena shared hosting biasanya
   memberi nama database dengan prefix akun. Import dilakukan pada database baru/kosong;
   skrip SQL menghapus lalu membuat ulang tabel-tabel KantinGo yang bernama sama.
4. Edit config.php:
   DB_HOST = hostname MySQL dari panel (sering localhost, tetapi ikuti panel)
   DB_NAME = nama database lengkap termasuk prefix
   DB_USER = username database lengkap termasuk prefix
   DB_PASS = password database
   DB_PORT = 3306 kecuali panel memberi port lain.
5. Upload ISI folder project KantinGo ke public_html (atau document root domain).
   Jangan upload folder .git. Paket ini sudah tidak menyertakan repositori Git.
6. Pastikan folder uploads dapat ditulisi oleh PHP. Mulai dari permission 755;
   gunakan 775 hanya jika server hosting mengharuskannya.
7. Akses domain melalui HTTPS. BASE_URL akan dideteksi otomatis untuk domain utama
   maupun subfolder. Jika deteksi URL hosting tidak sesuai, atur environment
   KANTINGO_BASE_URL ke URL aplikasi (misalnya https://contoh.com atau
   https://contoh.com/kantingo).
8. Untuk pembayaran Midtrans, isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY
   di config.php. Biarkan mode sandbox selama pengujian; aktifkan production
   hanya setelah akun dan URL notifikasi sudah dikonfigurasi di dashboard Midtrans.

AKUN DEMO
Password akun demo dari database bawaan: password.
Segera ubah password demo dan nonaktifkan/hapus akun demo sebelum aplikasi
dipakai publik. Password pendaftaran baru pada versi ini masih mengikuti
mekanisme aplikasi sumber; lakukan peningkatan hashing password sebelum
digunakan untuk produksi.

CATATAN PENTING
- PHP harus 8.1+ karena kode menggunakan fitur seperti match, union types,
  str_starts_with, dan return type never.
- Jika halaman putih/error 500, cek menu Errors atau error_log hosting.
- Jika CSS/JS tidak tampil, periksa URL aplikasi, path folder assets, dan cache browser.
- Jika koneksi DB gagal, cocokkan DB_HOST/DB_NAME/DB_USER/DB_PASS dari panel hosting.
- Kode pembayaran Midtrans membutuhkan ekstensi cURL.
- Jangan pernah membagikan file config.php, kredensial database, password FTP,
  atau Server Key Midtrans.

Paket ini telah diperiksa dengan php -l pada seluruh file PHP (PHP 8.4).
Pemeriksaan sintaks tidak menggantikan pengujian langsung di server hosting.
