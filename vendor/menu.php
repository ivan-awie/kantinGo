<?php
if (!isset($db, $vendor)) {
    header("Location: ./?page=menu");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'stock') {
    verify_csrf();
    $menuId = (int) ($_POST['menu_id'] ?? 0);
    $stok = ($_POST['stok_status'] ?? '') === 'habis' ? 'habis' : 'ready';
    $db->save('menu', ['stok_status' => $stok], ['menu_id' => $menuId, 'penjual_id' => $vendor['penjual_id']]);
    flash('Status stok menu diperbarui.');
    js_redirect('./?page=menu');
}

$tcari = trim($_POST['tcari'] ?? '');
if ($tcari !== '') {
    $menus = $db->sql(
        "SELECT m.*, k.nama_kategori
         FROM menu m
         LEFT JOIN kategori k ON k.kategori_id = m.kategori_id
         WHERE m.penjual_id = ? AND m.aktif = 1 AND m.nama_menu LIKE ?
         ORDER BY m.nama_menu",
        [$vendor['penjual_id'], "%$tcari%"]
    );
} else {
    $menus = $db->sql(
        "SELECT m.*, k.nama_kategori
         FROM menu m
         LEFT JOIN kategori k ON k.kategori_id = m.kategori_id
         WHERE m.penjual_id = ? AND m.aktif = 1
         ORDER BY m.nama_menu",
        [$vendor['penjual_id']]
    );
}
?>
<script>
function konfirmasi(id) {
  if (confirm("Yakin menu ini akan dihapus?") == true) {
    window.location.assign("./?page=del-menu&id=" + id);
  }
}
</script>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Kelola Menu</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Kelola Menu</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php show_flash(); ?>
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">Data Menu Stan</h3>
          <div class="card-tools">
            <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
              <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
              <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
            </button>
          </div>
        </div>
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <a href="./?page=form-menu" class="btn btn-primary">Tambah Menu</a>
            <form method="post" action="./?page=menu" class="d-flex gap-2">
              <input type="text" name="tcari" class="form-control" style="width: 220px;" placeholder="Cari nama menu..." value="<?= e($tcari) ?>" />
              <button type="submit" name="ccari" class="btn btn-outline-primary">Cari</button>
            </form>
          </div>

          <?php if (($_GET['pesan'] ?? '') === 'sukses'): ?>
            <div class="alert alert-success">Data menu berhasil disimpan...</div>
          <?php elseif (($_GET['pesan'] ?? '') === 'hapus'): ?>
            <div class="alert alert-warning">Menu berhasil dihapus...</div>
          <?php endif; ?>

          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Foto</th>
                  <th>Nama Menu</th>
                  <th>Kategori</th>
                  <th>Harga</th>
                  <th>Stok</th>
                  <th>Opsi</th>
                </tr>
              </thead>
              <tbody>
                <?php $n = 0; foreach ($menus as $m): $n++; ?>
                <?php
                  $img = $m['foto_menu']
                      ? '../uploads/' . rawurlencode($m['foto_menu'])
                      : '../assets/img/default-150x150.png';
                ?>
                <tr>
                  <td><?= $n ?></td>
                  <td><img src="<?= e($img) ?>" alt="<?= e($m['nama_menu']) ?>" class="menu-thumb" onerror="this.src='../assets/img/default-150x150.png'" /></td>
                  <td>
                    <b><?= e($m['nama_menu']) ?></b>
                    <?php if (!empty($m['deskripsi'])): ?>
                      <div class="small text-secondary"><?= e($m['deskripsi']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td><?= e($m['nama_kategori'] ?: '-') ?></td>
                  <td><?= rupiah($m['harga']) ?></td>
                  <td>
                    <form method="post" action="./?page=menu" class="d-flex gap-1">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                      <input type="hidden" name="action" value="stock" />
                      <input type="hidden" name="menu_id" value="<?= $m['menu_id'] ?>" />
                      <select name="stok_status" class="form-select form-select-sm" style="width: 100px;">
                        <option value="ready" <?= $m['stok_status'] === 'ready' ? 'selected' : '' ?>>Ready</option>
                        <option value="habis" <?= $m['stok_status'] === 'habis' ? 'selected' : '' ?>>Habis</option>
                      </select>
                      <button type="submit" class="btn btn-outline-success btn-sm">Ubah</button>
                    </form>
                  </td>
                  <td>
                    <a href="./?page=form-menu&id=<?= $m['menu_id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                    <a href="javascript:konfirmasi(<?= $m['menu_id'] ?>)" class="btn btn-danger btn-sm">Hapus</a>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if ($n === 0): ?>
                <tr>
                  <td colspan="7" class="text-center">
                    <?php if ($tcari !== ''): ?>
                      Tidak ada data sesuai kata kunci <b class="text-danger"><?= e($tcari) ?></b>
                    <?php else: ?>
                      Belum ada menu. Klik <b>Tambah Menu</b> untuk menambahkan.
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <div class="card-footer">Ditampilkan <?= $n ?> data menu.</div>
      </div>
    </div>
  </div>
</main>
