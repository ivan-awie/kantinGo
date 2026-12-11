<?php
if (!isset($db, $vendor)) {
    header("Location: ./");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_kios') {
    verify_csrf();
    $newStatus = $vendor['status_kios'] === 'buka' ? 'tutup' : 'buka';
    $db->save('penjual', ['status_kios' => $newStatus], ['penjual_id' => $vendor['penjual_id']]);
    flash('Status stan diubah menjadi ' . strtoupper($newStatus) . '.');
    js_redirect('./');
}

$c = $db->sql("
    SELECT
        COUNT(CASE WHEN status_pembayaran = 'paid' THEN 1 END) AS total_lunas,
        COUNT(CASE WHEN status_pesanan IN ('menunggu','diproses','siap_diambil') THEN 1 END) AS aktif,
        COUNT(CASE WHEN jenis_pembayaran = 'tunai' AND status_pembayaran = 'pending' AND status_pesanan != 'dibatalkan' THEN 1 END) AS tunai_pending,
        COALESCE(SUM(CASE WHEN status_pembayaran = 'paid' THEN total_bayar ELSE 0 END), 0) AS omzet
    FROM transaksi
    WHERE penjual_id = ?
", [$vendor['penjual_id']])[0];

$orders = $db->sql("
    SELECT t.*, u.nama AS nama_mahasiswa
    FROM transaksi t
    JOIN mahasiswa m ON m.mahasiswa_id = t.mahasiswa_id
    JOIN users u ON u.user_id = m.user_id
    WHERE t.penjual_id = ?
    ORDER BY t.created_at DESC
    LIMIT 15
", [$vendor['penjual_id']]);
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Selamat Datang, <?= e($vendor['nama_kios']) ?>..</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php show_flash(); ?>

      <div class="card mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <strong><?= e($vendor['nama_kios']) ?></strong> (<?= e($vendor['nomor_kios'] ?: '-') ?>)
            &middot; Status Stan:
            <span class="badge <?= $vendor['status_kios'] === 'buka' ? 'text-bg-success' : 'text-bg-secondary' ?>">
              <?= strtoupper($vendor['status_kios']) ?>
            </span>
          </div>
          <form method="post" action="./">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
            <input type="hidden" name="action" value="toggle_kios" />
            <button type="submit" class="btn btn-sm <?= $vendor['status_kios'] === 'buka' ? 'btn-outline-danger' : 'btn-success' ?>">
              <?= $vendor['status_kios'] === 'buka' ? 'Tutup Stan Sementara' : 'Buka Stan Sekarang' ?>
            </button>
          </form>
        </div>
      </div>

      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-primary">
            <div class="inner">
              <h3><?= (int) $c['total_lunas'] ?></h3>
              <p>Pesanan Lunas</p>
            </div>
            <i class="small-box-icon bi bi-check2-circle"></i>
            <a href="./?page=orders" class="small-box-footer link-light link-underline-opacity-0">
              Lihat Pesanan <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-warning">
            <div class="inner">
              <h3><?= (int) $c['aktif'] ?></h3>
              <p>Pesanan Aktif</p>
            </div>
            <i class="small-box-icon bi bi-hourglass-split"></i>
            <a href="./?page=orders" class="small-box-footer link-dark link-underline-opacity-0">
              Proses Pesanan <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-danger">
            <div class="inner">
              <h3><?= (int) $c['tunai_pending'] ?></h3>
              <p>Menunggu Bayar Tunai</p>
            </div>
            <i class="small-box-icon bi bi-cash-coin"></i>
            <a href="./?page=orders" class="small-box-footer link-light link-underline-opacity-0">
              Konfirmasi Tunai <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-success">
            <div class="inner">
              <h3><?= rupiah($c['omzet']) ?></h3>
              <p>Total Omzet Lunas</p>
            </div>
            <i class="small-box-icon bi bi-cash-stack"></i>
            <a href="./?page=menu" class="small-box-footer link-light link-underline-opacity-0">
              Kelola Menu <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Pesanan Terbaru</h3>
        </div>
        <div class="card-body table-responsive">
          <table class="table table-striped table-hover align-middle">
            <thead>
              <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Mahasiswa</th>
                <th>Metode</th>
                <th>Total</th>
                <th>Pembayaran</th>
                <th>Status Pesanan</th>
                <th>Opsi</th>
              </tr>
            </thead>
            <tbody>
              <?php $n = 0; foreach ($orders as $o): $n++; ?>
              <tr>
                <td><?= $n ?></td>
                <td><code><?= e($o['kode_transaksi']) ?></code></td>
                <td><?= e($o['nama_mahasiswa']) ?></td>
                <td><?= metode_pembayaran_badge($o['jenis_pembayaran'] ?? 'tunai', $o['metode_pembayaran']) ?></td>
                <td><?= rupiah($o['total_bayar']) ?></td>
                <td><?= status_pembayaran_badge($o['status_pembayaran']) ?></td>
                <td><?= status_pesanan_badge($o['status_pesanan']) ?></td>
                <td><a href="./?page=orders" class="btn btn-primary btn-sm">Kelola</a></td>
              </tr>
              <?php endforeach; ?>
              <?php if ($n === 0): ?>
              <tr><td colspan="8" class="text-center text-secondary">Belum ada pesanan masuk.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
