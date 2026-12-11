<?php
if (!isset($db, $mahasiswa)) {
    header("Location: ./?page=checkout");
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    flash('Keranjang masih kosong.', 'warning');
    js_redirect('./?page=cart');
}

$ids = array_map('intval', array_keys($cart));
$in = implode(',', array_fill(0, count($ids), '?'));
$items = $db->sql(
    "SELECT m.*, p.nama_kios, p.nomor_kios, p.user_id AS vendor_user_id
     FROM menu m
     JOIN penjual p ON p.penjual_id = m.penjual_id
     WHERE m.menu_id IN ($in) AND m.aktif = 1 AND m.stok_status = 'ready' AND p.status_kios = 'buka'",
    $ids
);

if (count($items) !== count($cart)) {
    flash('Ada menu yang sudah habis atau stan sedang tutup. Periksa kembali keranjang.', 'danger');
    js_redirect('./?page=cart');
}

$vendorId = (int) $items[0]['penjual_id'];
$vendorUserId = (int) $items[0]['vendor_user_id'];
$total = 0;
foreach ($items as $m) {
    if ((int) $m['penjual_id'] !== $vendorId) {
        flash('Checkout hanya untuk satu stan.', 'danger');
        js_redirect('./?page=cart');
    }
    $total += (int) $m['harga'] * (int) $cart[$m['menu_id']]['qty'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $metode = ($_POST['jenis_pembayaran'] ?? 'tunai') === 'midtrans' ? 'midtrans' : 'tunai';
    $pdo = $db->pdo();

    try {
        $pdo->beginTransaction();

        $code = 'KG' . date('ymdHis') . random_int(100, 999);
        $statusPesanan = $metode === 'tunai' ? 'menunggu' : 'menunggu_pembayaran';

        $db->insert('transaksi', [
            'kode_transaksi' => $code,
            'mahasiswa_id' => $mahasiswa['mahasiswa_id'],
            'penjual_id' => $vendorId,
            'total_bayar' => $total,
            'jenis_pembayaran' => $metode,
            'metode_pembayaran' => $metode,
            'status_pembayaran' => 'pending',
            'status_pesanan' => $statusPesanan,
        ]);
        $tid = $db->lastInsertId();

        foreach ($items as $m) {
            $db->insert('detail_transaksi', [
                'transaksi_id' => $tid,
                'menu_id' => $m['menu_id'],
                'jumlah' => (int) $cart[$m['menu_id']]['qty'],
                'harga_satuan' => (int) $m['harga'],
                'catatan' => trim($_POST['catatan'][$m['menu_id']] ?? ''),
            ]);
        }

        if ($metode === 'tunai') {
            $db->insert('pembayaran', [
                'transaksi_id' => $tid,
                'provider' => 'tunai',
                'provider_transaction_id' => 'CASH-' . $code,
                'status' => 'pending',
                'nominal' => $total,
                'catatan' => 'Menunggu pembayaran tunai di stan',
            ]);

            $db->insert('notifikasi', [
                'user_id' => $vendorUserId,
                'judul' => 'Pesanan Tunai Baru',
                'pesan' => 'Pesanan ' . $code . ' sebesar ' . rupiah($total) . ' (Bayar Tunai di Stan) siap diproses.',
            ]);
        }

        $pdo->commit();
        unset($_SESSION['cart'], $_SESSION['cart_vendor']);
        $_SESSION['last_order'] = $tid;
        js_redirect('./?page=pay&id=' . $tid);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('Checkout gagal: ' . $e->getMessage(), 'danger');
        js_redirect('./?page=cart');
    }
}
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Konfirmasi Pesanan</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item"><a href="./?page=cart">Keranjang</a></li>
              <li class="breadcrumb-item active" aria-current="page">Checkout</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <form method="post" action="./?page=checkout">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
        <div class="row">
          <div class="col-lg-7">
            <div class="card mb-3">
              <div class="card-header">
                <h3 class="card-title">Rincian Item &mdash; <?= e($items[0]['nama_kios']) ?> (<?= e($items[0]['nomor_kios']) ?>)</h3>
              </div>
              <div class="card-body">
                <?php foreach ($items as $m): ?>
                  <?php $qty = (int) $cart[$m['menu_id']]['qty']; ?>
                  <div class="border-bottom pb-3 mb-3">
                    <div class="d-flex justify-content-between">
                      <div>
                        <b><?= e($m['nama_menu']) ?></b>
                        <div class="small text-secondary"><?= $qty ?> &times; <?= rupiah($m['harga']) ?></div>
                      </div>
                      <b><?= rupiah((int) $m['harga'] * $qty) ?></b>
                    </div>
                    <input
                      class="form-control form-control-sm mt-2"
                      name="catatan[<?= $m['menu_id'] ?>]"
                      placeholder="Catatan khusus (contoh: pedas, tanpa sayur, es sedikit)..."
                    />
                  </div>
                <?php endforeach; ?>
                <div class="d-flex justify-content-between h5 mb-0">
                  <b>Total Pembayaran</b>
                  <b class="text-success"><?= rupiah($total) ?></b>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">Pilih Metode Pembayaran</h3>
              </div>
              <div class="card-body">
                <div class="form-check border rounded p-3 mb-3">
                  <input class="form-check-input" type="radio" name="jenis_pembayaran" id="payTunai" value="tunai" checked />
                  <label class="form-check-label d-block ms-1" for="payTunai">
                    <strong><i class="bi bi-cash-coin text-success me-1"></i> Tunai (Bayar di Stan / Kasir)</strong>
                    <div class="small text-secondary mt-1">
                      Pesanan langsung diteruskan ke antrean stan. Bayar secara tunai saat mengambil pesanan di stan.
                    </div>
                  </label>
                </div>

                <div class="form-check border rounded p-3 mb-4">
                  <input class="form-check-input" type="radio" name="jenis_pembayaran" id="payMidtrans" value="midtrans" />
                  <label class="form-check-label d-block ms-1" for="payMidtrans">
                    <strong><i class="bi bi-credit-card text-primary me-1"></i> Non-Tunai (Midtrans)</strong>
                    <div class="small text-secondary mt-1">
                      Bayar online via QRIS, GoPay, OVO, atau Virtual Account melalui Midtrans Snap.
                    </div>
                  </label>
                </div>

                <button type="submit" class="btn btn-success btn-lg w-100">
                  <i class="bi bi-check-circle me-1"></i> Buat Pesanan
                </button>
                <a href="./?page=cart" class="btn btn-outline-secondary w-100 mt-2">Kembali ke Keranjang</a>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</main>
