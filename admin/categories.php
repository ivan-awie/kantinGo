<?php
if (!isset($db)) {
    header("Location: ./?page=categories");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $nama = trim($_POST['nama_kategori'] ?? '');
    $id = (int) ($_POST['kategori_id'] ?? 0);

    try {
        if ($action === 'save' && $nama !== '') {
            if ($id > 0) {
                $db->save('kategori', ['nama_kategori' => $nama], ['kategori_id' => $id]);
                flash('Kategori berhasil diperbarui.');
            } else {
                $db->insert('kategori', ['nama_kategori' => $nama]);
                flash('Kategori baru berhasil ditambahkan.');
            }
        } elseif ($action === 'delete' && $id > 0) {
            $db->del('kategori', ['kategori_id' => $id]);
            flash('Kategori berhasil dihapus.');
        }
    } catch (Throwable $e) {
        flash('Gagal menyimpan kategori (mungkin nama sudah ada).', 'danger');
    }
    js_redirect('./?page=categories');
}

$editId = (int) ($_GET['edit'] ?? 0);
$editData = $editId > 0 ? $db->get('kategori', ['kategori_id' => $editId]) : null;
$categories = $db->sql("SELECT * FROM kategori ORDER BY nama_kategori");
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Kategori Menu</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Kategori Menu</li>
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
        <div class="col-md-4">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title"><?= $editData ? 'Edit Kategori' : 'Tambah Kategori' ?></h3>
            </div>
            <div class="card-body">
              <form method="post" action="./?page=categories">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                <input type="hidden" name="action" value="save" />
                <input type="hidden" name="kategori_id" value="<?= (int) ($editData['kategori_id'] ?? 0) ?>" />
                <div class="mb-3">
                  <label class="form-label">Nama Kategori</label>
                  <input type="text" class="form-control" name="nama_kategori" value="<?= e($editData['nama_kategori'] ?? '') ?>" required />
                </div>
                <button type="submit" class="btn btn-success">Simpan</button>
                <?php if ($editData): ?>
                  <a href="./?page=categories" class="btn btn-secondary">Batal</a>
                <?php endif; ?>
              </form>
            </div>
          </div>
        </div>

        <div class="col-md-8">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Daftar Kategori</h3>
            </div>
            <div class="card-body table-responsive">
              <table class="table table-striped table-hover align-middle">
                <thead>
                  <tr>
                    <th>No</th>
                    <th>Nama Kategori</th>
                    <th>Opsi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $n = 0; foreach ($categories as $c): $n++; ?>
                  <tr>
                    <td><?= $n ?></td>
                    <td><?= e($c['nama_kategori']) ?></td>
                    <td>
                      <a href="./?page=categories&edit=<?= $c['kategori_id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                      <form method="post" action="./?page=categories" class="d-inline" onsubmit="return confirm('Yakin kategori ini akan dihapus?')">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
                        <input type="hidden" name="action" value="delete" />
                        <input type="hidden" name="kategori_id" value="<?= $c['kategori_id'] ?>" />
                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                      </form>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                  <?php if ($n === 0): ?>
                  <tr><td colspan="3" class="text-center text-secondary">Belum ada kategori.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
