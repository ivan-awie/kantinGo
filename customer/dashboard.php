<?php
if (!isset($db, $mahasiswa)) {
    header("Location: ./");
    exit;
}

$summary = $db->sql("
    SELECT
        COUNT(*) AS total_pesanan,
        COUNT(CASE WHEN status_pesanan IN ('menunggu_pembayaran','menunggu','diproses','siap_diambil') THEN 1 END) AS aktif,
        COUNT(CASE WHEN status_pembayaran = 'pending' AND status_pesanan != 'dibatalkan' THEN 1 END) AS belum_bayar,
        COUNT(CASE WHEN status_pesanan = 'selesai' THEN 1 END) AS selesai
    FROM transaksi
    WHERE mahasiswa_id = ?
", [$mahasiswa['mahasiswa_id']])[0];

$recentOrders = $db->sql("
    SELECT t.*, p.nama_kios, p.nomor_kios
    FROM transaksi t
    JOIN penjual p ON p.penjual_id = t.penjual_id
    WHERE t.mahasiswa_id = ?
    ORDER BY t.created_at DESC
    LIMIT 10
", [$mahasiswa['mahasiswa_id']]);
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Selamat Datang, <?= e(current_user()['nama']) ?>..</h1>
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
              <h3><?= (int) $summary['aktif'] ?></h3>
              <p>Pesanan Berjalan</p>
            </div>
            <i class="small-box-icon bi bi-hourglass-split"></i>
            <a href="./?page=orders" class="small-box-footer link-light link-underline-opacity-0">
              Pantau Pesanan <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-warning">
            <div class="inner">
              <h3><?= (int) $summary['belum_bayar'] ?></h3>
              <p>Menunggu Pembayaran</p>
            </div>
            <i class="small-box-icon bi bi-wallet2"></i>
            <a href="./?page=orders" class="small-box-footer link-dark link-underline-opacity-0">
              Lihat Tagihan <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-success">
            <div class="inner">
              <h3><?= cart_count() ?></h3>
              <p>Item di Keranjang</p>
            </div>
            <i class="small-box-icon bi bi-cart3"></i>
            <a href="./?page=cart" class="small-box-footer link-light link-underline-opacity-0">
              Buka Keranjang <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-info">
            <div class="inner">
              <h3><?= (int) $summary['selesai'] ?></h3>
              <p>Pesanan Selesai</p>
            </div>
            <i class="small-box-icon bi bi-check2-circle"></i>
            <a href="./?page=menu" class="small-box-footer link-light link-underline-opacity-0">
              Pesan Lagi <i class="bi bi-arrow-right-circle"></i>
            </a>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title">Pesanan Terbaru Saya</h3>
          <a href="./?page=menu" class="btn btn-success btn-sm">
            <i class="bi bi-cup-hot me-1"></i> Pesan Makanan Sekarang
          </a>
        </div>
        <div class="card-body table-responsive">
          <table class="table table-striped table-hover align-middle">
            <thead>
              <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Stan Kantin</th>
                <th>Metode</th>
                <th>Total</th>
                <th>Pembayaran</th>
                <th>Status Pesanan</th>
                <th>Opsi</th>
              </tr>
            </thead>
            <tbody>
              <?php $n = 0; foreach ($recentOrders as $o): $n++; ?>
              <tr>
                <td><?= $n ?></td>
                <td><code><?= e($o['kode_transaksi']) ?></code></td>
                <td><?= e($o['nama_kios']) ?> <span class="text-secondary small"><?= e($o['nomor_kios']) ?></span></td>
                <td><?= metode_pembayaran_badge($o['jenis_pembayaran'] ?? 'tunai', $o['metode_pembayaran']) ?></td>
                <td><?= rupiah($o['total_bayar']) ?></td>
                <td><?= status_pembayaran_badge($o['status_pembayaran']) ?></td>
                <td><?= status_pesanan_badge($o['status_pesanan']) ?></td>
                <td>
                  <?php if ($o['status_pembayaran'] === 'pending' && $o['status_pesanan'] !== 'dibatalkan'): ?>
                    <a href="./?page=pay&id=<?= $o['transaksi_id'] ?>" class="btn btn-success btn-sm">
                      <?= ($o['jenis_pembayaran'] ?? 'tunai') === 'tunai' ? 'Info Tunai' : 'Bayar' ?>
                    </a>
                  <?php endif; ?>
                  <a href="./?page=order-detail&id=<?= $o['transaksi_id'] ?>" class="btn btn-outline-primary btn-sm">Detail</a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if ($n === 0): ?>
              <tr><td colspan="8" class="text-center text-secondary">Belum ada pesanan. Yuk mulai pesan makanan di kantin!</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>
