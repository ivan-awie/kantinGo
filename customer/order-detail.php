<?php
if (!isset($db, $mahasiswa)) {
    header("Location: ./?page=orders");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
$rows = $db->sql(
    "SELECT t.*, p.nama_kios, p.nomor_kios
     FROM transaksi t
     JOIN penjual p ON p.penjual_id = t.penjual_id
     WHERE t.transaksi_id = ? AND t.mahasiswa_id = ?
     LIMIT 1",
    [$id, $mahasiswa['mahasiswa_id']]
);
$o = $rows[0] ?? false;

if (!$o) {
    echo '<main class="app-main"><div class="app-content"><div class="container-fluid"><div class="alert alert-danger mt-4">Pesanan tidak ditemukan.</div></div></div></main>';
    return;
}

$items = $db->sql(
    "SELECT dt.*, m.nama_menu FROM detail_transaksi dt JOIN menu m ON m.menu_id = dt.menu_id WHERE dt.transaksi_id = ?",
    [$id]
);
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Detail Pesanan</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item"><a href="./?page=orders">Pesanan Saya</a></li>
              <li class="breadcrumb-item active" aria-current="page">Detail</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <span class="text-secondary small">Kode Transaksi:</span>
            <strong class="ms-1"><code><?= e($o['kode_transaksi']) ?></code></strong>
          </div>
          <div class="d-flex gap-1">
            <?= metode_pembayaran_badge($o['jenis_pembayaran'] ?? 'tunai', $o['metode_pembayaran']) ?>
            <?= status_pembayaran_badge($o['status_pembayaran']) ?>
            <?= status_pesanan_badge($o['status_pesanan']) ?>
          </div>
        </div>
        <div class="card-body">
          <p class="mb-1"><strong>Stan Kantin:</strong> <?= e($o['nama_kios']) ?> (<?= e($o['nomor_kios'] ?: '-') ?>)</p>
          <p class="mb-3"><strong>Waktu Pemesanan:</strong> <?= date('d M Y H:i', strtotime($o['created_at'])) ?></p>

          <table class="table table-bordered align-middle">
            <thead>
              <tr>
                <th>Menu</th>
                <th>Jumlah</th>
                <th>Harga Satuan</th>
                <th>Subtotal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
              <tr>
                <td>
                  <?= e($it['nama_menu']) ?>
                  <?php if (!empty($it['catatan'])): ?>
                    <div class="small text-secondary">Catatan: <?= e($it['catatan']) ?></div>
                  <?php endif; ?>
                </td>
                <td><?= (int) $it['jumlah'] ?></td>
                <td><?= rupiah($it['harga_satuan']) ?></td>
                <td><?= rupiah($it['harga_satuan'] * $it['jumlah']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <th colspan="3" class="text-end">Total Bayar</th>
                <th class="text-success fs-5"><?= rupiah($o['total_bayar']) ?></th>
              </tr>
            </tfoot>
          </table>
        </div>
        <div class="card-footer">
          <a href="./?page=orders" class="btn btn-secondary">Kembali</a>
          <?php if ($o['status_pembayaran'] === 'pending' && $o['status_pesanan'] !== 'dibatalkan'): ?>
            <a href="./?page=pay&id=<?= $o['transaksi_id'] ?>" class="btn btn-success">Ke Halaman Pembayaran</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>
