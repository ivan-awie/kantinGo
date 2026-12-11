<?php
if (!isset($db)) {
    header("Location: ./");
    exit;
}

$stats = $db->sql("
    SELECT
        (SELECT COUNT(*) FROM users WHERE role = 'mahasiswa') AS mahasiswa,
        (SELECT COUNT(*) FROM penjual) AS penjual,
        (SELECT COUNT(*) FROM penjual WHERE status_verifikasi = 'menunggu') AS penjual_pending,
        (SELECT COUNT(*) FROM transaksi) AS transaksi,
        (SELECT COALESCE(SUM(total_bayar), 0) FROM transaksi WHERE status_pembayaran = 'paid') AS omzet_total,
        (SELECT COALESCE(SUM(total_bayar), 0) FROM transaksi WHERE status_pembayaran = 'paid' AND jenis_pembayaran = 'tunai') AS omzet_tunai,
        (SELECT COALESCE(SUM(total_bayar), 0) FROM transaksi WHERE status_pembayaran = 'paid' AND jenis_pembayaran = 'midtrans') AS omzet_midtrans
")[0];

$recentOrders = $db->sql("
    SELECT t.*, u.nama AS nama_mahasiswa, p.nama_kios
    FROM transaksi t
    JOIN mahasiswa m ON m.mahasiswa_id = t.mahasiswa_id
    JOIN users u ON u.user_id = m.user_id
    JOIN penjual p ON p.penjual_id = t.penjual_id
    ORDER BY t.created_at DESC
    LIMIT 10
");
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Selamat Datang Administrator..</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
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

      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-primary">
            <div class="inner">
              <h3><?= (int) $stats['mahasiswa'] ?></h3>
              <p>Mahasiswa Terdaftar</p>
            </div>
            <i class="small-box-icon bi bi-people"></i>
            <a href="./?page=transactions" class="small-box-footer link-light link-underline-opacity-0">
              Lihat Transaksi <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-success">
            <div class="inner">
              <h3><?= (int) $stats['penjual'] ?></h3>
              <p>Stan Kantin (<?= (int) $stats['penjual_pending'] ?> menunggu)</p>
            </div>
            <i class="small-box-icon bi bi-shop"></i>
            <a href="./?page=vendors" class="small-box-footer link-light link-underline-opacity-0">
              Kelola Stan <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-warning">
            <div class="inner">
              <h3><?= (int) $stats['transaksi'] ?></h3>
              <p>Total Transaksi</p>
            </div>
            <i class="small-box-icon bi bi-receipt"></i>
            <a href="./?page=transactions" class="small-box-footer link-dark link-underline-opacity-0">
              Monitoring <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-info">
            <div class="inner">
              <h3><?= rupiah($stats['omzet_total']) ?></h3>
              <p>Omzet Lunas (Tunai &amp; Midtrans)</p>
            </div>
            <i class="small-box-icon bi bi-cash-stack"></i>
            <a href="./?page=reports" class="small-box-footer link-light link-underline-opacity-0">
              Laporan Omzet <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-6">
          <div class="info-box">
            <span class="info-box-icon text-bg-dark shadow-sm"><i class="bi bi-cash-coin"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Omzet Pembayaran Tunai (Lunas)</span>
              <span class="info-box-number"><?= rupiah($stats['omzet_tunai']) ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="info-box">
            <span class="info-box-icon text-bg-primary shadow-sm"><i class="bi bi-credit-card"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Omzet Pembayaran Non-Tunai / Midtrans (Lunas)</span>
              <span class="info-box-number"><?= rupiah($stats['omzet_midtrans']) ?></span>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Transaksi Terbaru</h3>
              <div class="card-tools">
                <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
                  <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
                  <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
                </button>
              </div>
            </div>
            <div class="card-body table-responsive">
              <table class="table table-striped table-hover align-middle">
                <thead>
                  <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Mahasiswa</th>
                    <th>Stan</th>
                    <th>Metode</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status Pesanan</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $n = 0; foreach ($recentOrders as $o): $n++; ?>
                  <tr>
                    <td><?= $n ?></td>
                    <td><code><?= e($o['kode_transaksi']) ?></code></td>
                    <td><?= e($o['nama_mahasiswa']) ?></td>
                    <td><?= e($o['nama_kios']) ?></td>
                    <td><?= metode_pembayaran_badge($o['jenis_pembayaran'] ?? 'tunai', $o['metode_pembayaran']) ?></td>
                    <td><?= rupiah($o['total_bayar']) ?></td>
                    <td><?= status_pembayaran_badge($o['status_pembayaran']) ?></td>
                    <td><?= status_pesanan_badge($o['status_pesanan']) ?></td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if ($n === 0): ?>
                  <tr><td colspan="8" class="text-center text-secondary">Belum ada transaksi.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <div class="card-footer">
              <a href="./?page=transactions" class="btn btn-primary btn-sm">Lihat Semua Transaksi</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
