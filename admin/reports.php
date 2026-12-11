<?php
if (!isset($db)) {
    header("Location: ./?page=reports");
    exit;
}

$rows = $db->sql("
    SELECT
        p.nama_kios,
        COUNT(t.transaksi_id) AS jumlah_pesanan,
        COALESCE(SUM(CASE WHEN t.status_pembayaran = 'paid' AND t.jenis_pembayaran = 'tunai' THEN t.total_bayar ELSE 0 END), 0) AS omzet_tunai,
        COALESCE(SUM(CASE WHEN t.status_pembayaran = 'paid' AND t.jenis_pembayaran = 'midtrans' THEN t.total_bayar ELSE 0 END), 0) AS omzet_midtrans,
        COALESCE(SUM(CASE WHEN t.status_pembayaran = 'paid' THEN t.total_bayar ELSE 0 END), 0) AS omzet
    FROM penjual p
    LEFT JOIN transaksi t ON t.penjual_id = p.penjual_id
    GROUP BY p.penjual_id
    ORDER BY omzet DESC
");

$totalTunai = array_sum(array_column($rows, 'omzet_tunai'));
$totalMidtrans = array_sum(array_column($rows, 'omzet_midtrans'));
$totalAll = array_sum(array_column($rows, 'omzet'));
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Laporan Penjualan</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Laporan</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <div class="row mb-3">
        <div class="col-md-4">
          <div class="info-box">
            <span class="info-box-icon text-bg-dark shadow-sm"><i class="bi bi-cash-coin"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Total Omzet Tunai</span>
              <span class="info-box-number"><?= rupiah($totalTunai) ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="info-box">
            <span class="info-box-icon text-bg-primary shadow-sm"><i class="bi bi-credit-card"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Total Omzet Midtrans</span>
              <span class="info-box-number"><?= rupiah($totalMidtrans) ?></span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="info-box">
            <span class="info-box-icon text-bg-success shadow-sm"><i class="bi bi-graph-up-arrow"></i></span>
            <div class="info-box-content">
              <span class="info-box-text">Total Omzet Lunas</span>
              <span class="info-box-number"><?= rupiah($totalAll) ?></span>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Laporan Penjualan Per Stan</h3>
        </div>
        <div class="card-body table-responsive">
          <table class="table table-striped table-hover align-middle">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Stan</th>
                <th>Jumlah Pesanan</th>
                <th>Omzet Tunai</th>
                <th>Omzet Non-Tunai (Midtrans)</th>
                <th>Total Omzet Lunas</th>
              </tr>
            </thead>
            <tbody>
              <?php $n = 0; foreach ($rows as $r): $n++; ?>
              <tr>
                <td><?= $n ?></td>
                <td><b><?= e($r['nama_kios']) ?></b></td>
                <td><?= (int) $r['jumlah_pesanan'] ?></td>
                <td><?= rupiah($r['omzet_tunai']) ?></td>
                <td><?= rupiah($r['omzet_midtrans']) ?></td>
                <td class="fw-bold text-success"><?= rupiah($r['omzet']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
