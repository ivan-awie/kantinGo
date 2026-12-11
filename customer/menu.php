<?php
if (!isset($db, $mahasiswa)) {
    header("Location: ./?page=menu");
    exit;
}

$search = trim($_GET['q'] ?? $_POST['tcari'] ?? '');
$category = (int) ($_GET['kategori'] ?? 0);
$vendorFilter = (int) ($_GET['stan'] ?? 0);

$sql = "SELECT m.*, p.nama_kios, p.nomor_kios, k.nama_kategori
        FROM menu m
        JOIN penjual p ON p.penjual_id = m.penjual_id
        LEFT JOIN kategori k ON k.kategori_id = m.kategori_id
        WHERE m.aktif = 1
          AND m.stok_status = 'ready'
          AND p.status_kios = 'buka'
          AND p.status_verifikasi = 'disetujui'";
$params = [];

if ($search !== '') {
    $sql .= " AND (m.nama_menu LIKE ? OR p.nama_kios LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($category > 0) {
    $sql .= " AND m.kategori_id = ?";
    $params[] = $category;
}
if ($vendorFilter > 0) {
    $sql .= " AND m.penjual_id = ?";
    $params[] = $vendorFilter;
}

$sql .= " ORDER BY p.nama_kios, m.nama_menu";
$menus = $db->sql($sql, $params);
$categories = $db->sql("SELECT * FROM kategori ORDER BY nama_kategori");
$stans = $db->sql("SELECT penjual_id, nama_kios, nomor_kios FROM penjual WHERE status_kios = 'buka' AND status_verifikasi = 'disetujui' ORDER BY nama_kios");
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Jelajahi Menu Kantin</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Menu Kantin</li>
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
          <form method="get" action="./" class="row g-2 align-items-center mb-3">
            <input type="hidden" name="page" value="menu" />
            <div class="col-md-4">
              <input type="text" name="q" class="form-control" placeholder="Cari makanan atau nama stan..." value="<?= e($search) ?>" />
            </div>
            <div class="col-md-3">
              <select name="stan" class="form-select">
                <option value="0">Semua Stan Buka</option>
                <?php foreach ($stans as $st): ?>
                  <option value="<?= $st['penjual_id'] ?>" <?= $vendorFilter === (int) $st['penjual_id'] ? 'selected' : '' ?>>
                    <?= e($st['nama_kios']) ?> <?= $st['nomor_kios'] ? '(' . e($st['nomor_kios']) . ')' : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <select name="kategori" class="form-select">
                <option value="0">Semua Kategori</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= $c['kategori_id'] ?>" <?= $category === (int) $c['kategori_id'] ? 'selected' : '' ?>>
                    <?= e($c['nama_kategori']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
              <button type="submit" class="btn btn-primary w-100">Cari</button>
              <?php if ($search !== '' || $category > 0 || $vendorFilter > 0): ?>
                <a href="./?page=menu" class="btn btn-outline-secondary">Reset</a>
              <?php endif; ?>
            </div>
          </form>

          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm <?= $category === 0 ? 'btn-success' : 'btn-outline-secondary' ?>" href="./?page=menu<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>">
              Semua
            </a>
            <?php foreach ($categories as $c): ?>
              <a class="btn btn-sm <?= $category === (int) $c['kategori_id'] ? 'btn-success' : 'btn-outline-secondary' ?>"
                 href="./?page=menu&kategori=<?= $c['kategori_id'] ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>">
                <?= e($c['nama_kategori']) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <?php foreach ($menus as $m): ?>
          <?php
          $img = $m['foto_menu']
              ? '../uploads/' . rawurlencode($m['foto_menu'])
              : '../assets/img/photo1.png';
          ?>
          <div class="col-6 col-md-4 col-xl-3">
            <div class="card food-card h-100">
              <img class="food-img card-img-top" src="<?= e($img) ?>" alt="<?= e($m['nama_menu']) ?>" onerror="this.src='../assets/img/photo1.png'" />
              <div class="card-body d-flex flex-column">
                <div class="small text-secondary">
                  <i class="bi bi-shop me-1"></i><?= e($m['nama_kios']) ?> <?= e($m['nomor_kios']) ?>
                </div>
                <h5 class="card-title fw-bold mt-1 mb-1 w-100"><?= e($m['nama_menu']) ?></h5>
                <?php if (!empty($m['nama_kategori'])): ?>
                  <div class="mb-2"><span class="badge text-bg-light border"><?= e($m['nama_kategori']) ?></span></div>
                <?php endif; ?>
                <?php if (!empty($m['deskripsi'])): ?>
                  <p class="small text-secondary mb-2"><?= e($m['deskripsi']) ?></p>
                <?php endif; ?>
                <div class="fs-5 fw-bold text-success mt-auto mb-2"><?= rupiah($m['harga']) ?></div>
                <form method="post" action="./add-to-cart.php">
                  <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                  <input type="hidden" name="menu_id" value="<?= $m['menu_id'] ?>" />
                  <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-cart-plus me-1"></i> Tambah ke Keranjang
                  </button>
                </form>
              </div>
            </div>
          </div>
        <?php endforeach; ?>

        <?php if (!$menus): ?>
          <div class="col-12">
            <div class="card">
              <div class="card-body text-center py-5 text-secondary">
                <i class="bi bi-search fs-1 d-block mb-2"></i>
                <h5>Belum ada menu tersedia</h5>
                <p class="mb-0">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
