KANTINGO - CLICK & COLLECT KANTIN KAMPUS (Tampilan & Arsitektur SIAKAD / AdminLTE 4)
====================================================================================

FITUR UTAMA
- Tampilan dan alur kerja mengikuti pola SIAKAD (AdminLTE 4, Bootstrap 5, Light/Dark Mode,
  layout-fixed sidebar-expand-lg, routing `?page=...` melalui `route.php`, dan class `Database` di `config.php`).
- Autentikasi berbasis role: Admin, Penjual, Mahasiswa.
- Pembayaran Tunai (Bayar di Stan/Kasir) & Non-Tunai (Midtrans Snap).
- Mahasiswa: Jelajahi menu, keranjang 1 stan per checkout, checkout pilih Tunai atau Midtrans,
  tracking status pesanan, halaman info bayar tunai / Midtrans.
- Penjual: Buka/tutup stan, CRUD menu + upload foto + status stok, kelola pesanan masuk,
  konfirmasi pembayaran tunai di stan, alur status pesanan (menunggu -> diproses -> siap_diambil -> selesai).
- Admin: Verifikasi stan kantin, kelola kategori menu, monitoring transaksi (Tunai & Midtrans),
  rekap settlement non-tunai, laporan omzet per stan.

INSTALASI DATABASE (XAMPP / LARAGON)
1. Pastikan Apache dan MySQL aktif.
2. Buka http://localhost/phpmyadmin
3. Import file `database/kantingo_db.sql` (database `kantingo_db` beserta tabel dan data awal
   akan dibuat saat file SQL diimport).
4. Cek konfigurasi koneksi di `config/database.php`:
   - DB_HOST = 'localhost'
   - DB_PORT = '3306'
   - DB_NAME = 'kantingo_db'
   - DB_USER = 'root'
   - DB_PASS = '' (kosong untuk default XAMPP)
5. Buka http://localhost/kantingo

AKUN DEMO (Password seluruh akun: password)
- Admin     : username `admin`   atau email `admin@kantingo.test`
- Mahasiswa : username `mhs1`    atau email `mahasiswa@kantingo.test`
- Mahasiswa2: username `mhs2`    atau email `budi@kantingo.test`
- Penjual 1 : username `vendor1` atau email `vendor@kantingo.test`
- Penjual 2 : username `vendor2` atau email `warungmbak@kantingo.test`
