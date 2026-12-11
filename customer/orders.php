<?php
if (!isset($db, $mahasiswa)) {
    header("Location: ./?page=orders");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    verify_csrf();
    $tid = (int) ($_POST['transaksi_id'] ?? 0);
    $order = $db->get('transaksi', ['transaksi_id' => $tid, 'mahasiswa_id' => $mahasiswa['mahasiswa_id']]);
    if ($order && $order['status_pembayaran'] === 'pending' && in_array($order['status_pesanan'], ['menunggu_pembayaran', 'menunggu'], true)) {
        $db->save('transaksi', [
            'status_pesanan' => 'dibatalkan',
            'status_pembayaran' => 'failed',
            'updated_at' => date('Y-m-d H:i:s'),
        ], ['transaksi_id' => $tid]);
        flash('Pesanan ' . $order['kode_transaksi'] . ' dibatalkan.', 'warning');
    }
    js_redirect('./?page=orders');
}

$orders = $db->sql("
    SELECT t.*, p.nama_kios, p.nomor_kios
    FROM transaksi t
    JOIN penjual p ON p.penjual_id = t.penjual_id
    WHERE t.mahasiswa_id = ?
    ORDER BY t.created_at DESC
", [$mahasiswa['mahasiswa_id']]);
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Pesanan Saya</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Pesanan Saya</li>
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
          <h3 class="card-title">Riwayat &amp; Status Pesanan</h3>
          <a href="./?page=menu" class="btn btn-primary btn-sm">Pesan Baru</a>
        </div>
        <div class="card-body table-responsive">
          <table class="table table-striped table-hover align-middle">
            <thead>
              <tr>
                <th>No</th>
                <th>Kode Transaksi</th>
                <th>Waktu</th>
                <th>Stan Kantin</th>
                <th>Metode</th>
                <th>Total</th>
                <th>Status Bayar</th>
                <th>Status Pesanan</th>
                <th>Opsi</th>
              </tr>
            </thead>
            <tbody>
              <?php $n = 0; foreach ($orders as $o): $n++; ?>
              <tr>
                <td><?= $n ?></td>
                <td><code><?= e($o['kode_transaksi']) ?></code></td>
                <td class="small"><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
                <td><?= e($o['nama_kios']) ?> <div class="small text-secondary"><?= e($o['nomor_kios']) ?></div></td>
                <td><?= metode_pembayaran_badge($o['jenis_pembayaran'] ?? 'tunai', $o['metode_pembayaran']) ?></td>
                <td class="fw-semibold"><?= rupiah($o['total_bayar']) ?></td>
                <td><?= status_pembayaran_badge($o['status_pembayaran']) ?></td>
                <td><?= status_pesanan_badge($o['status_pesanan']) ?></td>
                <td>
                  <div class="d-flex gap-1 flex-wrap">
                    <?php if ($o['status_pembayaran'] === 'pending' && $o['status_pesanan'] !== 'dibatalkan'): ?>
                      <a href="./?page=pay&id=<?= $o['transaksi_id'] ?>" class="btn btn-success btn-sm">
                        <?= ($o['jenis_pembayaran'] ?? 'tunai') === 'tunai' ? 'Info Tunai' : 'Bayar' ?>
                      </a>
                    <?php endif; ?>
                    <a href="./?page=order-detail&id=<?= $o['transaksi_id'] ?>" class="btn btn-outline-primary btn-sm">Detail</a>
                    <?php if ($o['status_pembayaran'] === 'pending' && in_array($o['status_pesanan'], ['menunggu_pembayaran', 'menunggu'], true)): ?>
                      <form method="post" action="./?page=orders" onsubmit="return confirm('Batalkan pesanan ini?')">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                        <input type="hidden" name="action" value="cancel" />
                        <input type="hidden" name="transaksi_id" value="<?= $o['transaksi_id'] ?>" />
                        <button type="submit" class="btn btn-outline-danger btn-sm">Batal</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if ($n === 0): ?>
              <tr><td colspan="9" class="text-center text-secondary">Belum ada pesanan. <a href="./?page=menu">Mulai pesan sekarang</a></td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
