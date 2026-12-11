<?php
if (!isset($db, $vendor)) {
    header("Location: ./?page=orders");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['transaksi_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $order = $db->get('transaksi', ['transaksi_id' => $id, 'penjual_id' => $vendor['penjual_id']]);

    if (!$order) {
        flash('Transaksi tidak ditemukan.', 'danger');
        js_redirect('./?page=orders');
    }

    $mhsUser = $db->sql(
        "SELECT u.user_id FROM mahasiswa m JOIN users u ON u.user_id = m.user_id WHERE m.mahasiswa_id = ?",
        [$order['mahasiswa_id']]
    )[0] ?? null;

    if ($action === 'confirm_cash') {
        if ($order['jenis_pembayaran'] === 'tunai' && $order['status_pembayaran'] === 'pending') {
            $nextOrderStatus = $order['status_pesanan'] === 'menunggu_pembayaran' ? 'menunggu' : $order['status_pesanan'];
            $db->save('transaksi', [
                'status_pembayaran' => 'paid',
                'status_pesanan' => $nextOrderStatus,
                'waktu_bayar' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ], ['transaksi_id' => $id]);

            $existingPay = $db->get('pembayaran', ['transaksi_id' => $id, 'provider' => 'tunai']);
            if ($existingPay) {
                $db->save('pembayaran', [
                    'status' => 'paid',
                    'catatan' => 'Pembayaran tunai diterima oleh penjual',
                ], ['pembayaran_id' => $existingPay['pembayaran_id']]);
            } else {
                $db->insert('pembayaran', [
                    'transaksi_id' => $id,
                    'provider' => 'tunai',
                    'provider_transaction_id' => 'CASH-' . $order['kode_transaksi'],
                    'status' => 'paid',
                    'nominal' => (int) $order['total_bayar'],
                    'catatan' => 'Pembayaran tunai diterima oleh penjual',
                ]);
            }

            if ($mhsUser) {
                $db->insert('notifikasi', [
                    'user_id' => $mhsUser['user_id'],
                    'judul' => 'Pembayaran Tunai Dikonfirmasi',
                    'pesan' => 'Pembayaran tunai untuk pesanan ' . $order['kode_transaksi'] . ' telah diterima stan.',
                ]);
            }
            flash('Pembayaran tunai berhasil dikonfirmasi Lunas.');
        }
    } elseif ($action === 'confirm_cash_and_finish') {
        if ($order['jenis_pembayaran'] === 'tunai' && $order['status_pesanan'] === 'siap_diambil') {
            $db->save('transaksi', [
                'status_pembayaran' => 'paid',
                'status_pesanan' => 'selesai',
                'waktu_bayar' => $order['waktu_bayar'] ?: date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ], ['transaksi_id' => $id]);

            $existingPay = $db->get('pembayaran', ['transaksi_id' => $id, 'provider' => 'tunai']);
            if ($existingPay) {
                $db->save('pembayaran', [
                    'status' => 'paid',
                    'catatan' => 'Pembayaran tunai diterima & pesanan selesai',
                ], ['pembayaran_id' => $existingPay['pembayaran_id']]);
            } else {
                $db->insert('pembayaran', [
                    'transaksi_id' => $id,
                    'provider' => 'tunai',
                    'provider_transaction_id' => 'CASH-' . $order['kode_transaksi'],
                    'status' => 'paid',
                    'nominal' => (int) $order['total_bayar'],
                    'catatan' => 'Pembayaran tunai diterima & pesanan selesai',
                ]);
            }

            if ($mhsUser) {
                $db->insert('notifikasi', [
                    'user_id' => $mhsUser['user_id'],
                    'judul' => 'Pesanan Selesai',
                    'pesan' => 'Pesanan ' . $order['kode_transaksi'] . ' telah dibayar tunai dan selesai.',
                ]);
            }
            flash('Pembayaran tunai diterima dan pesanan ditandai Selesai.');
        }
    } elseif ($action === 'cancel') {
        if (in_array($order['status_pesanan'], ['menunggu_pembayaran', 'menunggu'], true) && $order['status_pembayaran'] === 'pending') {
            $db->save('transaksi', [
                'status_pesanan' => 'dibatalkan',
                'status_pembayaran' => 'failed',
                'updated_at' => date('Y-m-d H:i:s'),
            ], ['transaksi_id' => $id]);
            if ($mhsUser) {
                $db->insert('notifikasi', [
                    'user_id' => $mhsUser['user_id'],
                    'judul' => 'Pesanan Dibatalkan',
                    'pesan' => 'Pesanan ' . $order['kode_transaksi'] . ' dibatalkan oleh stan.',
                ]);
            }
            flash('Pesanan dibatalkan.', 'warning');
        }
    } else {
        $next = $_POST['status'] ?? '';
        $allowed = ['menunggu' => 'diproses', 'diproses' => 'siap_diambil', 'siap_diambil' => 'selesai'];
        $current = $order['status_pesanan'];

        $canProceed = isset($allowed[$current]) && $allowed[$current] === $next;
        // Untuk Midtrans harus sudah paid sebelum diproses; untuk Tunai boleh diproses sambil menunggu bayar, tapi harus paid sebelum selesai
        if ($canProceed) {
            if ($order['jenis_pembayaran'] === 'midtrans' && $order['status_pembayaran'] !== 'paid') {
                flash('Pesanan Midtrans belum lunas, belum bisa diproses.', 'danger');
            } elseif ($next === 'selesai' && $order['status_pembayaran'] !== 'paid') {
                flash('Konfirmasi pembayaran tunai terlebih dahulu sebelum menyelesaikan pesanan.', 'warning');
            } else {
                $db->save('transaksi', [
                    'status_pesanan' => $next,
                    'updated_at' => date('Y-m-d H:i:s'),
                ], ['transaksi_id' => $id]);

                if ($mhsUser) {
                    $labelStatus = ucwords(str_replace('_', ' ', $next));
                    $db->insert('notifikasi', [
                        'user_id' => $mhsUser['user_id'],
                        'judul' => 'Update Status Pesanan',
                        'pesan' => 'Pesanan ' . $order['kode_transaksi'] . ' kini berstatus: ' . $labelStatus . '.',
                    ]);
                }
                flash('Status pesanan berhasil diperbarui.');
            }
        } else {
            flash('Perubahan status tidak valid.', 'danger');
        }
    }
    js_redirect('./?page=orders');
}

$filterStatus = $_POST['status_filter'] ?? $_GET['status_filter'] ?? '';
$filterMetode = $_POST['metode_filter'] ?? $_GET['metode_filter'] ?? '';
$tcari = trim($_POST['tcari'] ?? '');

$sql = "SELECT t.*, u.nama AS nama_mahasiswa, m.nim
        FROM transaksi t
        JOIN mahasiswa m ON m.mahasiswa_id = t.mahasiswa_id
        JOIN users u ON u.user_id = m.user_id
        WHERE t.penjual_id = ?";
$params = [$vendor['penjual_id']];

if ($tcari !== '') {
    $sql .= " AND (t.kode_transaksi LIKE ? OR u.nama LIKE ?)";
    $params[] = "%$tcari%";
    $params[] = "%$tcari%";
}
if ($filterStatus !== '') {
    $sql .= " AND t.status_pesanan = ?";
    $params[] = $filterStatus;
}
if (in_array($filterMetode, ['tunai', 'midtrans'], true)) {
    $sql .= " AND t.jenis_pembayaran = ?";
    $params[] = $filterMetode;
}

$sql .= " ORDER BY t.created_at DESC";
$orders = $db->sql($sql, $params);
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Pesanan Masuk</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Pesanan Masuk</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php show_flash(); ?>

      <div class="card mb-3">
        <div class="card-body">
          <form method="post" action="./?page=orders" class="row g-2">
            <div class="col-md-4">
              <input type="text" name="tcari" class="form-control" placeholder="Cari kode transaksi / nama mahasiswa..." value="<?= e($tcari) ?>" />
            </div>
            <div class="col-md-3">
              <select name="metode_filter" class="form-select">
                <option value="">Semua Metode Pembayaran</option>
                <option value="tunai" <?= $filterMetode === 'tunai' ? 'selected' : '' ?>>Tunai (Bayar di Stan)</option>
                <option value="midtrans" <?= $filterMetode === 'midtrans' ? 'selected' : '' ?>>Non-Tunai (Midtrans)</option>
              </select>
            </div>
            <div class="col-md-3">
              <select name="status_filter" class="form-select">
                <option value="">Semua Status Pesanan</option>
                <option value="menunggu" <?= $filterStatus === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                <option value="diproses" <?= $filterStatus === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                <option value="siap_diambil" <?= $filterStatus === 'siap_diambil' ? 'selected' : '' ?>>Siap Diambil</option>
                <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                <option value="dibatalkan" <?= $filterStatus === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
              </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
              <button type="submit" class="btn btn-primary">Filter</button>
              <a href="./?page=orders" class="btn btn-outline-secondary">Reset</a>
            </div>
          </form>
        </div>
      </div>

      <div class="row g-3">
        <?php foreach ($orders as $o): ?>
          <?php
          $items = $db->sql(
              "SELECT dt.*, m.nama_menu FROM detail_transaksi dt JOIN menu m ON m.menu_id = dt.menu_id WHERE dt.transaksi_id = ?",
              [$o['transaksi_id']]
          );
          $nextMap = ['menunggu' => 'diproses', 'diproses' => 'siap_diambil', 'siap_diambil' => 'selesai'];
          $nextStatus = $nextMap[$o['status_pesanan']] ?? null;
          $nextLabel = ['diproses' => 'Terima / Proses', 'siap_diambil' => 'Siap Diambil', 'selesai' => 'Tandai Selesai'][$nextStatus] ?? '';
          ?>
          <div class="col-12">
            <div class="card">
              <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                  <strong><code><?= e($o['kode_transaksi']) ?></code></strong>
                  &middot; <?= e($o['nama_mahasiswa']) ?> <span class="text-secondary small">(NIM: <?= e($o['nim']) ?>)</span>
                  <div class="small text-secondary"><?= date('d M Y H:i', strtotime($o['created_at'])) ?></div>
                </div>
                <div class="d-flex gap-1 flex-wrap">
                  <?= metode_pembayaran_badge($o['jenis_pembayaran'] ?? 'tunai', $o['metode_pembayaran']) ?>
                  <?= status_pembayaran_badge($o['status_pembayaran']) ?>
                  <?= status_pesanan_badge($o['status_pesanan']) ?>
                </div>
              </div>
              <div class="card-body">
                <ul class="list-group list-group-flush mb-3">
                  <?php foreach ($items as $it): ?>
                  <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <div>
                      <?= e($it['nama_menu']) ?> &times; <?= (int) $it['jumlah'] ?>
                      <?php if (!empty($it['catatan'])): ?>
                        <div class="small text-secondary">Catatan: <?= e($it['catatan']) ?></div>
                      <?php endif; ?>
                    </div>
                    <span><?= rupiah($it['harga_satuan'] * $it['jumlah']) ?></span>
                  </li>
                  <?php endforeach; ?>
                </ul>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                  <div class="h5 mb-0 fw-bold text-success">Total: <?= rupiah($o['total_bayar']) ?></div>

                  <div class="d-flex gap-2 flex-wrap">
                    <?php if (($o['jenis_pembayaran'] ?? 'tunai') === 'tunai' && $o['status_pembayaran'] === 'pending' && $o['status_pesanan'] !== 'dibatalkan'): ?>
                      <form method="post" action="./?page=orders" onsubmit="return confirm('Konfirmasi uang tunai sebesar <?= rupiah($o['total_bayar']) ?> sudah diterima?')">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                        <input type="hidden" name="transaksi_id" value="<?= $o['transaksi_id'] ?>" />
                        <input type="hidden" name="action" value="confirm_cash" />
                        <button type="submit" class="btn btn-dark btn-sm">
                          <i class="bi bi-cash-coin me-1"></i> Konfirmasi Bayar Tunai
                        </button>
                      </form>
                    <?php endif; ?>

                    <?php if ($nextStatus): ?>
                      <?php if ($nextStatus === 'selesai' && ($o['jenis_pembayaran'] ?? 'tunai') === 'tunai' && $o['status_pembayaran'] === 'pending'): ?>
                        <form method="post" action="./?page=orders" onsubmit="return confirm('Terima pembayaran tunai & selesaikan pesanan?')">
                          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                          <input type="hidden" name="transaksi_id" value="<?= $o['transaksi_id'] ?>" />
                          <input type="hidden" name="action" value="confirm_cash_and_finish" />
                          <button type="submit" class="btn btn-success btn-sm">
                            <i class="bi bi-check2-all me-1"></i> Terima Tunai &amp; Selesaikan
                          </button>
                        </form>
                      <?php elseif (($o['jenis_pembayaran'] ?? 'tunai') === 'tunai' || $o['status_pembayaran'] === 'paid'): ?>
                        <form method="post" action="./?page=orders">
                          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                          <input type="hidden" name="transaksi_id" value="<?= $o['transaksi_id'] ?>" />
                          <input type="hidden" name="status" value="<?= e($nextStatus) ?>" />
                          <button type="submit" class="btn btn-primary btn-sm"><?= e($nextLabel) ?></button>
                        </form>
                      <?php endif; ?>
                    <?php endif; ?>

                    <?php if (in_array($o['status_pesanan'], ['menunggu_pembayaran', 'menunggu'], true) && $o['status_pembayaran'] === 'pending'): ?>
                      <form method="post" action="./?page=orders" onsubmit="return confirm('Yakin membatalkan pesanan ini?')">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                        <input type="hidden" name="transaksi_id" value="<?= $o['transaksi_id'] ?>" />
                        <input type="hidden" name="action" value="cancel" />
                        <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>

        <?php if (!$orders): ?>
          <div class="col-12">
            <div class="card">
              <div class="card-body text-center text-secondary py-5">Belum ada pesanan masuk.</div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
