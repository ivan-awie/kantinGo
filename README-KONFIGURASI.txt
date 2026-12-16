PETA KONFIGURASI KANTINGO
=========================

config.php
  Bootstrap utama yang dipanggil halaman-halaman proyek. Untuk kompatibilitas, halaman
  lama tetap boleh memanggil file ini. Hindari meletakkan pengaturan khusus di sini.

config/app.php
  Pengaturan umum aplikasi: APP_NAME, BASE_URL, BASE_PATH, session, timezone, dan helper
  tampilan/autentikasi.

config/database.php
  Pengaturan database saja: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, class Database,
  dan helper db(). Bila database error, mulai diagnosis dari file ini dan Error Log hosting.

config/assets.php
  Fungsi asset_url(), css_asset(), dan js_asset(). Fungsi ini membangun URL lokal untuk CSS
  dan JavaScript serta menambah parameter versi agar cache browser diperbarui saat aset
  berubah.

config/midtrans.php
  Pengaturan mode Sandbox/Production dan kredensial Midtrans. Ini terpisah dari database.

includes/lte-head.php
  Tempat pemanggilan CSS utama AdminLTE dan style.css.

includes/lte-scripts.php
  Tempat pemanggilan JavaScript utama AdminLTE dan app.js.

assets/css/
  File tampilan: adminlte.css dan style.css.

assets/js/
  File JavaScript: adminlte.js dan app.js.

PEMETAAN ERROR CEPAT
--------------------
Database bermasalah     -> config/database.php + Error Log [KantinGo][DATABASE]
CSS tidak termuat       -> config/assets.php + includes/lte-head.php + Network > CSS + log [KantinGo][ASSET]
JavaScript tidak jalan  -> config/assets.php + includes/lte-scripts.php + Network/Console > JS + log [KantinGo][ASSET]
Midtrans bermasalah     -> config/midtrans.php + log/response dari Midtrans

Catatan: semua halaman lama tetap menggunakan config.php sebagai pintu masuk utama. Jangan
menghapus config.php atau mengganti semua require_once secara manual.
