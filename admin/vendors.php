<?php
if (!isset($db)) {
    header("Location: ./?page=vendors");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['penjual_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['menunggu', 'disetujui', 'ditolak'], true)
        ? $_POST['status']
        : 'menunggu';
    $db->save('penjual', ['status_verifikasi' => $status], ['penjual_id' => $id]);
    flash('Status verifikasi stan kantin berhasil diperbarui.');
    js_redirect('./?page=vendors');
}

$tcari = trim($_POST['tcari'] ?? '');
if ($tcari !== '') {
    $vendors = $db->sql(
        "SELECT p.*, u.nama, u.email, u.user
         FROM penjual p
         JOIN users u ON u.user_id = p.user_id
         WHERE p.nama_kios LIKE ? OR u.nama LIKE ? OR u.email LIKE ?
         ORDER BY p.created_at DESC",
        ["%$tcari%", "%$tcari%", "%$tcari%"]
    );
} else {
    $vendors = $db->sql("
        SELECT p.*, u.nama, u.email, u.user
        FROM penjual p
        JOIN users u ON u.user_id = p.user_id
        ORDER BY p.created_at DESC
    ");
}
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Manajemen Stan Kantin</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Kelola Stan</li>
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
          <h3 class="card-title">Data Stan / Penjual Kantin</h3>
          <div class="card-tools">
            <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse" aria-label="Collapse card">
              <i data-lte-icon="expand" class="bi bi-plus-lg"></i>
              <i data-lte-icon="collapse" class="bi bi-dash-lg"></i>
            </button>
          </div>
        </div>
        <div class="card-body">
          <form method="post" action="./?page=vendors" class="row g-2 mb-3">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
            <div class="col-auto">
              <input type="text" name="tcari" class="form-control" placeholder="Cari nama stan / pemilik" value="<?= e($tcari) ?>" />
            </div>
            <div class="col-auto">
              <button type="submit" name="ccari" class="btn btn-primary">Cari</button>
              <?php if ($tcari !== ''): ?>
                <a href="./?page=vendors" class="btn btn-outline-secondary">Reset</a>
              <?php endif; ?>
            </div>
          </form>

          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Nama Stan</th>
                  <th>Pemilik</th>
                  <th>Nomor Stan</th>
                  <th>Status Kios</th>
                  <th>Status Verifikasi</th>
                  <th>Opsi Persetujuan</th>
                </tr>
              </thead>
              <tbody>
                <?php $n = 0; foreach ($vendors as $v): $n++; ?>
                <tr>
                  <td><?= $n ?></td>
                  <td><b><?= e($v['nama_kios']) ?></b></td>
                  <td>
                    <?= e($v['nama']) ?>
                    <div class="small text-secondary">@<?= e($v['user']) ?> · <?= e($v['email']) ?></div>
                  </td>
                  <td><?= e($v['nomor_kios'] ?: '-') ?></td>
                  <td>
                    <span class="badge <?= $v['status_kios'] === 'buka' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                      <?= e(ucfirst($v['status_kios'])) ?>
                    </span>
                  </td>
                  <td>
                    <?php
                    $verBadge = match ($v['status_verifikasi']) {
                        'disetujui' => 'text-bg-success',
                        'ditolak' => 'text-bg-danger',
                        default => 'text-bg-warning',
                    };
                    ?>
                    <span class="badge <?= $verBadge ?>"><?= e(ucfirst($v['status_verifikasi'])) ?></span>
                  </td>
                  <td>
                    <form method="post" action="./?page=vendors" class="d-flex gap-1">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                      <input type="hidden" name="penjual_id" value="<?= $v['penjual_id'] ?>" />
                      <select class="form-select form-select-sm" name="status" style="width: 140px;">
                        <option value="menunggu" <?= $v['status_verifikasi'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                        <option value="disetujui" <?= $v['status_verifikasi'] === 'disetujui' ? 'selected' : '' ?>>Setujui</option>
                        <option value="ditolak" <?= $v['status_verifikasi'] === 'ditolak' ? 'selected' : '' ?>>Tolak</option>
                      </select>
                      <button type="submit" class="btn btn-success btn-sm">Simpan</button>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php if ($n === 0): ?>
                <tr><td colspan="7" class="text-center text-secondary">Data stan tidak ditemukan.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <div class="card-footer">Ditampilkan <?= $n ?> data stan.</div>
      </div>
    </div>
  </div>
</main>
