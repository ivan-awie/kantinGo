<?php
if (!isset($db, $mahasiswa)) {
    header("Location: ./?page=orders");
    exit;
}

require_once dirname(__DIR__) . '/config/midtrans.php';

$id = (int) ($_GET['id'] ?? 0);
$rows = $db->sql(
    "SELECT t.*, p.nama_kios, p.nomor_kios, p.user_id AS vendor_user_id
     FROM transaksi t
     JOIN penjual p ON p.penjual_id = t.penjual_id
     WHERE t.transaksi_id = ? AND t.mahasiswa_id = ?
     LIMIT 1",
    [$id, $mahasiswa['mahasiswa_id']]
);
$order = $rows[0] ?? false;

if (!$order) {
    echo '<main class="app-main"><div class="app-content"><div class="container-fluid"><div class="alert alert-danger mt-4">Pesanan tidak ditemukan.</div></div></div></main>';
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $order['status_pembayaran'] === 'pending' && $order['status_pesanan'] !== 'dibatalkan') {
    verify_csrf();
    $switchTo = $_POST['switch_method'] ?? '';
    if ($switchTo === 'tunai') {
        $db->save('transaksi', [
            'jenis_pembayaran' => 'tunai',
            'metode_pembayaran' => 'tunai',
            'status_pesanan' => 'menunggu',
            'updated_at' => date('Y-m-d H:i:s'),
        ], ['transaksi_id' => $id]);

        if (!$db->get('pembayaran', ['transaksi_id' => $id, 'provider' => 'tunai'])) {
            $db->insert('pembayaran', [
                'transaksi_id' => $id,
                'provider' => 'tunai',
                'provider_transaction_id' => 'CASH-' . $order['kode_transaksi'],
                'status' => 'pending',
                'nominal' => (int) $order['total_bayar'],
                'catatan' => 'Beralih ke pembayaran tunai di stan',
            ]);
        }

        $db->insert('notifikasi', [
            'user_id' => $order['vendor_user_id'],
            'judul' => 'Pesanan Tunai Baru',
            'pesan' => 'Pesanan ' . $order['kode_transaksi'] . ' memilih bayar Tunai di stan.',
        ]);

        flash('Metode pembayaran diubah ke Tunai (Bayar di Stan).');
        js_redirect('./?page=pay&id=' . $id);
    } elseif ($switchTo === 'midtrans') {
        $db->save('transaksi', [
            'jenis_pembayaran' => 'midtrans',
            'metode_pembayaran' => 'midtrans',
            'status_pesanan' => $order['status_pesanan'] === 'menunggu' ? 'menunggu_pembayaran' : $order['status_pesanan'],
            'updated_at' => date('Y-m-d H:i:s'),
        ], ['transaksi_id' => $id]);
        flash('Metode pembayaran diubah ke Non-Tunai (Midtrans).');
        js_redirect('./?page=pay&id=' . $id);
    }
}

$error = null;
if (($order['jenis_pembayaran'] ?? 'tunai') === 'midtrans' && $order['status_pembayaran'] === 'pending' && empty($order['snap_token'])) {
    try {
        $items = $db->sql(
            "SELECT dt.*, m.nama_menu FROM detail_transaksi dt JOIN menu m ON m.menu_id = dt.menu_id WHERE dt.transaksi_id = ?",
            [$id]
        );
        $payload = [
            'transaction_details' => [
                'order_id' => $order['kode_transaksi'],
                'gross_amount' => (int) $order['total_bayar'],
            ],
            'customer_details' => [
                'first_name' => current_user()['nama'],
                'email' => current_user()['email'],
            ],
            'item_details' => array_map(fn($x) => [
                'id' => (string) $x['menu_id'],
                'price' => (int) $x['harga_satuan'],
                'quantity' => (int) $x['jumlah'],
                'name' => substr($x['nama_menu'], 0, 50),
            ], $items),
            'callbacks' => [
                'finish' => BASE_URL . '/customer/?page=orders',
            ],
        ];
        $result = midtrans_api('/snap/v1/transactions', $payload);
        $db->save('transaksi', [
            'snap_token' => $result['token'] ?? null,
            'payment_url' => $result['redirect_url'] ?? null,
        ], ['transaksi_id' => $id]);
        $order['snap_token'] = $result['token'] ?? null;
        $order['payment_url'] = $result['redirect_url'] ?? null;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Pembayaran Pesanan</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item"><a href="./?page=orders">Pesanan</a></li>
              <li class="breadcrumb-item active" aria-current="page">Pembayaran</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php show_flash(); ?>

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title">Kode Transaksi: <code><?= e($order['kode_transaksi']) ?></code></h3>
          <?= metode_pembayaran_badge($order['jenis_pembayaran'] ?? 'tunai', $order['metode_pembayaran']) ?>
        </div>
        <div class="card-body">
          <p class="mb-1">Stan Kantin: <strong><?= e($order['nama_kios']) ?></strong> (<?= e($order['nomor_kios'] ?: '-') ?>)</p>
          <p class="mb-3">Status Pesanan: <?= status_pesanan_badge($order['status_pesanan']) ?> &middot; Status Pembayaran: <?= status_pembayaran_badge($order['status_pembayaran']) ?></p>

          <div class="alert alert-light border d-flex justify-content-between align-items-center">
            <span class="fs-5">Total Pembayaran</span>
            <strong class="fs-3 text-success"><?= rupiah($order['total_bayar']) ?></strong>
          </div>

          <?php if ($order['status_pembayaran'] === 'paid'): ?>
            <div class="alert alert-success">
              <i class="bi bi-check-circle-fill me-1"></i> Pembayaran sudah diterima. Terima kasih!
            </div>
          <?php elseif (($order['jenis_pembayaran'] ?? 'tunai') === 'tunai'): ?>
            <div class="alert alert-info">
              <h5 class="alert-heading"><i class="bi bi-cash-coin me-1"></i> Instruksi Pembayaran Tunai</h5>
              <p class="mb-1">
                Pesanan Anda telah dikirim ke antrean <strong><?= e($order['nama_kios']) ?></strong>.
              </p>
              <p class="mb-0">
                Silakan tunjukkan kode pesanan <strong><code><?= e($order['kode_transaksi']) ?></code></strong> dan bayar tunai sebesar
                <strong><?= rupiah($order['total_bayar']) ?></strong> langsung di kasir/stan saat mengambil makanan.
              </p>
            </div>
            <?php if ($order['status_pesanan'] !== 'dibatalkan'): ?>
              <form method="post" action="./?page=pay&id=<?= $id ?>" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                <input type="hidden" name="switch_method" value="midtrans" />
                <button type="submit" class="btn btn-outline-primary">Ubah ke Pembayaran Non-Tunai (Midtrans)</button>
              </form>
            <?php endif; ?>
          <?php else: ?>
            <?php if ($error): ?>
              <div class="alert alert-warning">
                <strong>Midtrans belum siap:</strong> <?= e($error) ?><br />
                <small>Anda dapat langsung beralih ke metode <b>Tunai (Bayar di Stan)</b> di bawah ini.</small>
              </div>
            <?php elseif ($order['payment_url']): ?>
              <a class="btn btn-success btn-lg me-2" href="<?= e($order['payment_url']) ?>" target="_blank" rel="noopener">
                <i class="bi bi-credit-card me-1"></i> Bayar Sekarang via Midtrans
              </a>
            <?php endif; ?>

            <?php if ($order['status_pesanan'] !== 'dibatalkan'): ?>
              <form method="post" action="./?page=pay&id=<?= $id ?>" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                <input type="hidden" name="switch_method" value="tunai" />
                <button type="submit" class="btn btn-dark">
                  <i class="bi bi-cash-coin me-1"></i> Ganti ke Bayar Tunai di Stan
                </button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <div class="card-footer">
          <a href="./?page=orders" class="btn btn-secondary">Lihat Daftar Pesanan Saya</a>
          <a href="./?page=order-detail&id=<?= $id ?>" class="btn btn-outline-primary">Detail Pesanan</a>
        </div>
      </div>
    </div>
  </div>
</main>
