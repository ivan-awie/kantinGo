<?php
if (!isset($db, $vendor)) {
    header("Location: ./?page=profil");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $namaKios = trim($_POST['nama_kios'] ?? '');
    $nomorKios = trim($_POST['nomor_kios'] ?? '');
    $statusKios = ($_POST['status_kios'] ?? '') === 'tutup' ? 'tutup' : 'buka';

    if ($namaKios === '') {
        flash('Nama stan wajib diisi.', 'danger');
    } else {
        $db->save('penjual', [
            'nama_kios' => $namaKios,
            'nomor_kios' => $nomorKios,
            'status_kios' => $statusKios,
        ], ['penjual_id' => $vendor['penjual_id']]);
        flash('Profil stan berhasil diperbarui.');
    }
    js_redirect('./?page=profil');
}
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Profil Stan</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Profil Stan</li>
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
          <h3 class="card-title">Pengaturan Informasi Stan</h3>
        </div>
        <div class="card-body">
          <form method="post" action="./?page=profil">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
            <div class="mb-3 row">
              <label class="col-sm-2 col-form-label">Nama Stan / Kios</label>
              <div class="col-sm-6">
                <input type="text" name="nama_kios" class="form-control" value="<?= e($vendor['nama_kios']) ?>" required />
              </div>
            </div>
            <div class="mb-3 row">
              <label class="col-sm-2 col-form-label">Nomor Stan</label>
              <div class="col-sm-4">
                <input type="text" name="nomor_kios" class="form-control" value="<?= e($vendor['nomor_kios']) ?>" />
              </div>
            </div>
            <div class="mb-3 row">
              <label class="col-sm-2 col-form-label">Status Kios</label>
              <div class="col-sm-4">
                <select name="status_kios" class="form-select">
                  <option value="buka" <?= $vendor['status_kios'] === 'buka' ? 'selected' : '' ?>>Buka</option>
                  <option value="tutup" <?= $vendor['status_kios'] === 'tutup' ? 'selected' : '' ?>>Tutup</option>
                </select>
              </div>
            </div>
            <div class="row">
              <div class="col-sm-10 offset-sm-2">
                <button type="submit" class="btn btn-success">Simpan Perubahan</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
