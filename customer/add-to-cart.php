<?php
require_once dirname(__DIR__) . '/config.php';
require_role('mahasiswa');
verify_csrf();

$id = (int) ($_POST['menu_id'] ?? 0);
$db = new Database();
$rows = $db->sql(
    "SELECT m.menu_id, m.penjual_id, m.nama_menu, m.harga, m.stok_status
     FROM menu m
     JOIN penjual p ON p.penjual_id = m.penjual_id
     WHERE m.menu_id = ? AND m.aktif = 1 AND p.status_kios = 'buka' AND p.status_verifikasi = 'disetujui'
     LIMIT 1",
    [$id]
);
$m = $rows[0] ?? false;

if (!$m || $m['stok_status'] !== 'ready') {
    flash('Menu tidak tersedia atau stan sedang tutup.', 'danger');
    header('Location: ./?page=menu');
    exit;
}

if (!empty($_SESSION['cart']) && (int) ($_SESSION['cart_vendor'] ?? 0) !== (int) $m['penjual_id']) {
    flash('Satu checkout hanya dapat berisi menu dari satu stan. Kosongkan keranjang terlebih dahulu.', 'warning');
    header('Location: ./?page=cart');
    exit;
}

$_SESSION['cart_vendor'] = (int) $m['penjual_id'];
$_SESSION['cart'][$id]['qty'] = min(20, (int) ($_SESSION['cart'][$id]['qty'] ?? 0) + 1);
flash($m['nama_menu'] . ' ditambahkan ke keranjang.');
header('Location: ./?page=cart');
exit;
