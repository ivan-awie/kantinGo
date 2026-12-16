KANTINGO - PAKET PEMISAHAN KONFIGURASI
=======================================

PERUBAHAN
---------
1. config/app.php       : URL dasar, session, timezone, dan helper umum aplikasi.
2. config/database.php : host, port, nama database, user, password, class Database,
                         serta fungsi db(). Pengaturan database tidak lagi bercampur
                         dengan CSS/JS.
3. config/assets.php    : helper URL aset CSS/JS dan versi otomatis berdasarkan waktu
                         perubahan file (cache busting).
4. config/midtrans.php  : konfigurasi kredensial dan fungsi integrasi Midtrans.
5. config.php           : bootstrap utama / kompatibilitas untuk halaman-halaman lama.
6. includes/lte-head.php dan includes/lte-scripts.php menjadi tempat utama pemanggilan
   AdminLTE CSS dan JavaScript. Folder aset tetap di assets/css dan assets/js.
7. config/.htaccess     : mencegah file konfigurasi diakses langsung melalui browser.

CARA PASANG DI HOSTING
----------------------
1. Backup seluruh file proyek lama.
2. Ekstrak isi ZIP ini ke folder web utama hosting (document root), sehingga index.php,
   config.php, assets/, config/, admin/, vendor/, dan customer/ ada pada tingkat yang sama.
3. Buka config/database.php. Isi DB_HOST, DB_PORT, DB_NAME, DB_USER, dan DB_PASS sesuai
   informasi database dari panel hosting. Jangan memakai password FTP kecuali penyedia
   hosting memang menyatakan password tersebut juga merupakan password database.
4. Nilai default DB_HOST/DB_NAME/DB_USER di dalam file ini mengikuti konfigurasi proyek
   yang sudah ada. DB_PASS masih berupa placeholder dan harus diganti dengan password
   database yang benar.
5. Pastikan database sudah dibuat dan file database/kantingo_db.sql sudah diimpor melalui
   phpMyAdmin.
6. Untuk Midtrans, isi kunci di config/midtrans.php. Gunakan Server Key dan Client Key
   dari lingkungan Sandbox untuk pengujian. Aktifkan mode Production hanya ketika akun
   dan konfigurasi produksi sudah siap.
7. Buka domain menggunakan HTTPS, kemudian uji login mahasiswa, dashboard penjual,
   dashboard admin, pemesanan, dan pembayaran.

CARA PASANG DI LARAGON / XAMPP
-----------------------------
1. Ekstrak proyek ke htdocs/kantingo.
2. Import database/kantingo_db.sql melalui phpMyAdmin.
3. Atur config/database.php: DB_HOST='localhost', DB_PORT='3306', DB_NAME='kantingo_db',
   DB_USER='root', DB_PASS='' (sesuaikan bila MySQL lokal Anda memakai password).
4. Buka http://localhost/kantingo.

PEMERIKSAAN SAAT ADA ERROR
--------------------------
A. Masalah database / HTTP 500 saat query:
   - Periksa hanya config/database.php terlebih dahulu.
   - Pastikan host, nama database, username, password, dan port benar.
   - Pastikan database dan tabel sudah diimpor.
   - Periksa Error Log hosting. Pesan database diberi awalan [KantinGo][DATABASE].

B. Tampilan berantakan / CSS tidak termuat:
   - Periksa config/assets.php dan includes/lte-head.php.
   - File aset yang hilang dicatat dengan awalan [KantinGo][ASSET] di Error Log.
   - Buka browser Developer Tools (F12) > Network, filter CSS.
   - Pastikan assets/css/adminlte.css dan assets/css/style.css berstatus 200, bukan 404.

C. Tombol/menu/fitur JavaScript tidak bekerja:
   - Periksa config/assets.php dan includes/lte-scripts.php.
   - File aset yang hilang dicatat dengan awalan [KantinGo][ASSET] di Error Log.
   - Di Developer Tools (F12) > Network, filter JS; pastikan file berstatus 200.
   - Periksa tab Console untuk SyntaxError atau error JavaScript.
   - Jika error berasal dari CDN, periksa koneksi internet atau URL CDN.

D. Setelah mengubah CSS/JS:
   - Helper aset menambahkan parameter versi dari waktu modifikasi file.
   - Muat ulang halaman dengan Ctrl+F5 jika browser masih menampilkan cache lama.

CATATAN KEAMANAN
----------------
- Jangan menaruh password database, FTP, atau Midtrans di screenshot/chat publik.
- Ganti kredensial FTP/hosting yang pernah terlihat pada tangkapan layar.
- Simpan password database dan kunci Midtrans secara privat. Bila hosting mendukung
  environment variables, gunakan KANTINGO_DB_PASS, KANTINGO_MIDTRANS_SERVER_KEY,
  KANTINGO_MIDTRANS_CLIENT_KEY, dan KANTINGO_MIDTRANS_PRODUCTION.
- File config/ dilindungi .htaccess dari akses HTTP langsung. Jangan menghapus file itu.

KOMPATIBILITAS
--------------
Kode proyek ini menggunakan fitur PHP 8.1 atau lebih baru. Aktifkan ekstensi PDO MySQL
(PDO_MYSQL) dan cURL pada pengaturan PHP hosting.

BATAS PENGUJIAN
---------------
Pemeriksaan sintaks lokal tidak dapat membuktikan bahwa hosting dapat terhubung ke database
atau CDN. Pengujian koneksi nyata tetap harus dilakukan pada akun hosting Anda.
