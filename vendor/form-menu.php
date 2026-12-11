<?php
if (!isset($db, $vendor)) {
    header("Location: ./?page=menu");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
$data = [
    'nama_menu' => '',
    'kategori_id' => '',
    'harga' => '',
    'deskripsi' => '',
    'stok_status' => 'ready',
    'foto_menu' => '',
];

if ($id > 0) {
    $found = $db->get('menu', ['menu_id' => $id, 'penjual_id' => $vendor['penjual_id'], 'aktif' => 1]);
    if ($found) {
        $data = $found;
    } else {
        flash('Menu tidak ditemukan.', 'danger');
        js_redirect('./?page=menu');
    }
}

$categories = $db->sql("SELECT * FROM kategori ORDER BY nama_kategori");

if (isset($_POST['csimpan'])) {
    verify_csrf();
    $nama = trim($_POST['nama_menu'] ?? '');
    $kat = (int) ($_POST['kategori_id'] ?? 0);
    $harga = max(1, (int) ($_POST['harga'] ?? 0));
    $desk = trim($_POST['deskripsi'] ?? '');
    $stok = ($_POST['stok_status'] ?? '') === 'habis' ? 'habis' : 'ready';
    $fotoName = $data['foto_menu'] ?? null;

    if (!empty($_FILES['foto_menu']['name']) && $_FILES['foto_menu']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['foto_menu']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $newFile = 'menu_' . $vendor['penjual_id'] . '_' . time() . '_' . random_int(100, 999) . '.' . $ext;
            $uploadPath = BASE_PATH . '/uploads/' . $newFile;
            if (move_uploaded_file($_FILES['foto_menu']['tmp_name'], $uploadPath)) {
                $fotoName = $newFile;
            }
        }
    }

    if ($nama === '') {
        flash('Nama menu wajib diisi.', 'danger');
    } else {
        $payload = [
            'penjual_id' => $vendor['penjual_id'],
            'kategori_id' => $kat > 0 ? $kat : null,
            'nama_menu' => $nama,
            'deskripsi' => $desk,
            'harga' => $harga,
            'stok_status' => $stok,
            'foto_menu' => $fotoName ?: null,
        ];

        if ($id === 0) {
            $db->insert('menu', $payload);
        } else {
            $db->save('menu', $payload, ['menu_id' => $id, 'penjual_id' => $vendor['penjual_id']]);
        }
        js_redirect('./?page=menu&pesan=sukses');
    }
}
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3"><?= $id > 0 ? 'Edit Menu' : 'Tambah Menu' ?></h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item"><a href="./?page=menu">Kelola Menu</a></li>
              <li class="breadcrumb-item active" aria-current="page"><?= $id > 0 ? 'Edit' : 'Tambah' ?></li>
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
          <h3 class="card-title">Masukan Data Menu</h3>
        </div>
        <div class="card-body">
          <form action="./?page=form-menu<?= $id > 0 ? '&id=' . $id : '' ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />

            <div class="mb-3 row">
              <label class="col-sm-2 col-form-label">Nama Menu</label>
              <div class="col-sm-6">
                <input type="text" name="nama_menu" class="form-control" value="<?= e($data['nama_menu']) ?>" required />
              </div>
            </div>

            <div class="mb-3 row">
              <label class="col-sm-2 col-form-label">Kategori</label>
              <div class="col-sm-4">
                <select name="kategori_id" class="form-select">
                  <option value="">-- Pilih Kategori --</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['kategori_id'] ?>" <?= (int) $data['kategori_id'] === (int) $cat['kategori_id'] ? 'selected' : '' ?>>
                      <?= e($cat['nama_kategori']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="mb-3 row">
              <label class="col-sm-2 col-form-label">Harga (Rp)</label>
              <div class="col-sm-4">
                <input type="number" name="harga" class="form-control" min="1" value="<?= e($data['harga']) ?>" required />
              </div>
            </div>

            <div class="mb-3 row">
              <label class="col-sm-2 col-form-label">Stok Status</label>
              <div class="col-sm-4">
                <select name="stok_status" class="form-select">
                  <option value="ready" <?= $data['stok_status'] === 'ready' ? 'selected' : '' ?>>Ready</option>
                  <option value="habis" <?= $data['stok_status'] === 'habis' ? 'selected' : '' ?>>Habis</option>
                </select>
              </div>
            </div>

            <div class="mb-3 row">
              <label class="col-sm-2 col-form-label">Deskripsi</label>
              <div class="col-sm-6">
                <textarea name="deskripsi" class="form-control" rows="3"><?= e($data['deskripsi']) ?></textarea>
              </div>
            </div>

            <div class="mb-3 row">
              <label class="col-sm-2 col-form-label">Foto Menu (Opsional)</label>
              <div class="col-sm-6">
                <input type="file" name="foto_menu" class="form-control" accept=".jpg,.jpeg,.png,.webp" />
                <?php if (!empty($data['foto_menu'])): ?>
                  <div class="mt-2">
                    <img src="../uploads/<?= rawurlencode($data['foto_menu']) ?>" alt="" class="menu-thumb" />
                    <small class="text-secondary ms-2"><?= e($data['foto_menu']) ?></small>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <div class="row">
              <div class="col-sm-10 offset-sm-2">
                <input type="submit" name="csimpan" class="btn btn-success" value="Simpan" />
                <a href="./?page=menu" class="btn btn-secondary">Kembali</a>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
