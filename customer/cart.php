<?php
if (!isset($db, $mahasiswa)) {
    header("Location: ./?page=cart");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['clear_cart'])) {
        unset($_SESSION['cart'], $_SESSION['cart_vendor']);
        flash('Keranjang dikosongkan.');
    } elseif (isset($_POST['remove'])) {
        unset($_SESSION['cart'][(int) $_POST['remove']]);
    } elseif (isset($_POST['qty'])) {
        foreach ($_POST['qty'] as $id => $qty) {
            $q = max(0, min(20, (int) $qty));
            if ($q === 0) {
                unset($_SESSION['cart'][(int) $id]);
            } else {
                $_SESSION['cart'][(int) $id]['qty'] = $q;
            }
        }
        flash('Keranjang diperbarui.');
    }
    if (empty($_SESSION['cart'])) {
        unset($_SESSION['cart_vendor']);
    }
    js_redirect('./?page=cart');
}

$cart = $_SESSION['cart'] ?? [];
$items = [];
$total = 0;
if ($cart) {
    $ids = array_map('intval', array_keys($cart));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $items = $db->sql(
        "SELECT m.*, p.nama_kios, p.nomor_kios
         FROM menu m
         JOIN penjual p ON p.penjual_id = m.penjual_id
         WHERE m.menu_id IN ($in) AND m.aktif = 1",
        $ids
    );
}
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Keranjang Belanja</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Keranjang</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php show_flash(); ?>

      <?php if (!$items): ?>
        <div class="card">
          <div class="card-body text-center py-5">
            <i class="bi bi-cart-x fs-1 text-secondary d-block mb-2"></i>
            <h5>Keranjang masih kosong</h5>
            <p class="text-secondary">Pilih makanan atau minuman dari stan kantin favoritmu.</p>
            <a href="./?page=menu" class="btn btn-success">Jelajahi Menu</a>
          </div>
        </div>
      <?php else: ?>
        <form method="post" action="./?page=cart">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title">
                Stan: <strong><?= e($items[0]['nama_kios']) ?></strong> <?= e($items[0]['nomor_kios']) ?>
              </h3>
              <button type="submit" name="clear_cart" value="1" class="btn btn-outline-danger btn-sm" onclick="return confirm('Kosongkan seluruh keranjang?')">
                Kosongkan Keranjang
              </button>
            </div>
            <div class="card-body table-responsive">
              <table class="table table-striped table-hover align-middle">
                <thead>
                  <tr>
                    <th>Menu</th>
                    <th>Harga</th>
                    <th style="width: 130px;">Jumlah</th>
                    <th>Subtotal</th>
                    <th>Opsi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($items as $m): ?>
                    <?php
                    $qty = (int) ($cart[$m['menu_id']]['qty'] ?? 0);
                    $sub = $qty * (int) $m['harga'];
                    $total += $sub;
                    ?>
                    <tr>
                      <td class="fw-semibold"><?= e($m['nama_menu']) ?></td>
                      <td><?= rupiah($m['harga']) ?></td>
                      <td>
                        <input class="form-control" type="number" min="0" max="20" name="qty[<?= $m['menu_id'] ?>]" value="<?= $qty ?>" />
                      </td>
                      <td class="fw-semibold"><?= rupiah($sub) ?></td>
                      <td>
                        <button type="submit" class="btn btn-danger btn-sm" name="remove" value="<?= $m['menu_id'] ?>">Hapus</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
              <div class="d-flex gap-2">
                <button class="btn btn-outline-primary" type="submit">Perbarui Keranjang</button>
                <a class="btn btn-outline-secondary" href="./?page=menu">Tambah Menu Lain</a>
              </div>
              <div class="text-end">
                <div class="text-secondary small">Total Sementara</div>
                <div class="h4 fw-bold text-success mb-2"><?= rupiah($total) ?></div>
                <a class="btn btn-success" href="./?page=checkout">
                  Lanjut Checkout <i class="bi bi-arrow-right ms-1"></i>
                </a>
              </div>
            </div>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</main>
