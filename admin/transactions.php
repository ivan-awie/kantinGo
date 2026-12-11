<?php
if (!isset($db)) {
    header("Location: ./?page=transactions");
    exit;
}

$tcari = trim($_POST['tcari'] ?? $_GET['q'] ?? '');
$filterMetode = $_POST['metode'] ?? $_GET['metode'] ?? '';
$filterBayar = $_POST['status_pembayaran'] ?? $_GET['status_pembayaran'] ?? '';

$sql = "SELECT t.*, u.nama AS nama_mahasiswa, m.nim, p.nama_kios
        FROM transaksi t
        JOIN mahasiswa m ON m.mahasiswa_id = t.mahasiswa_id
        JOIN users u ON u.user_id = m.user_id
        JOIN penjual p ON p.penjual_id = t.penjual_id
        WHERE 1=1";
$params = [];

if ($tcari !== '') {
    $sql .= " AND (t.kode_transaksi LIKE ? OR u.nama LIKE ? OR p.nama_kios LIKE ?)";
    $params[] = "%$tcari%";
    $params[] = "%$tcari%";
    $params[] = "%$tcari%";
}
if (in_array($filterMetode, ['tunai', 'midtrans'], true)) {
    $sql .= " AND t.jenis_pembayaran = ?";
    $params[] = $filterMetode;
}
if (in_array($filterBayar, ['pending', 'paid', 'failed', 'refunded'], true)) {
    $sql .= " AND t.status_pembayaran = ?";
    $params[] = $filterBayar;
}

$sql .= " ORDER BY t.created_at DESC LIMIT 300";
$orders = $db->sql($sql, $params);
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Monitoring Transaksi</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Transaksi</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Data Transaksi Masuk</h3>
          <div class="card-tools">
            <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
              <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
              <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
            </button>
          </div>
        </div>
        <div class="card-body">
          <form method="post" action="./?page=transactions" class="row g-2 mb-3">
            <div class="col-md-4">
              <input type="text" name="tcari" class="form-control" placeholder="Cari kode / mahasiswa / stan..." value="<?= e($tcari) ?>" />
            </div>
            <div class="col-md-3">
              <select name="metode" class="form-select">
                <option value="">Semua Metode Bayar</option>
                <option value="tunai" <?= $filterMetode === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                <option value="midtrans" <?= $filterMetode === 'midtrans' ? 'selected' : '' ?>>Non-Tunai (Midtrans)</option>
              </select>
            </div>
            <div class="col-md-3">
              <select name="status_pembayaran" class="form-select">
                <option value="">Semua Status Bayar</option>
                <option value="pending" <?= $filterBayar === 'pending' ? 'selected' : '' ?>>Belum Lunas</option>
                <option value="paid" <?= $filterBayar === 'paid' ? 'selected' : '' ?>>Lunas</option>
                <option value="failed" <?= $filterBayar === 'failed' ? 'selected' : '' ?>>Gagal / Batal</option>
              </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="./?page=transactions" class="btn btn-outline-secondary">Reset</a>
            </div>
          </form>

          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Kode</th>
                  <th>Waktu</th>
                  <th>Mahasiswa</th>
                  <th>Stan</th>
                  <th>Metode Bayar</th>
                  <th>Total</th>
                  <th>Status Bayar</th>
                  <th>Status Pesanan</th>
                </tr>
              </thead>
              <tbody>
                <?php $n = 0; foreach ($orders as $o): $n++; ?>
                <tr>
                  <td><?= $n ?></td>
                  <td><code><?= e($o['kode_transaksi']) ?></code></td>
                  <td class="small"><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
                  <td>
                    <?= e($o['nama_mahasiswa']) ?>
                    <div class="small text-secondary">NIM: <?= e($o['nim']) ?></div>
                  </td>
                  <td><?= e($o['nama_kios']) ?></td>
                  <td><?= metode_pembayaran_badge($o['jenis_pembayaran'] ?? 'tunai', $o['metode_pembayaran']) ?></td>
                  <td class="fw-semibold"><?= rupiah($o['total_bayar']) ?></td>
                  <td><?= status_pembayaran_badge($o['status_pembayaran']) ?></td>
                  <td><?= status_pesanan_badge($o['status_pesanan']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if ($n === 0): ?>
                <tr><td colspan="9" class="text-center text-secondary">Tidak ada data transaksi.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <div class="card-footer">Ditampilkan <?= $n ?> transaksi.</div>
      </div>
    </div>
  </div>
</main>
