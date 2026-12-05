<?php
require_once __DIR__ . '/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $user     = trim($_POST['user'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $kios     = trim($_POST['nama_kios'] ?? '');
    $nomor    = trim($_POST['nomor_kios'] ?? '');

    if ($user === '' || $nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || $kios === '') {
        $error = 'Lengkapi semua data wajib. Password minimal 6 karakter.';
    } else {
        $db = new Database();
        $pdo = $db->pdo();
        try {
            $pdo->beginTransaction();

            $db->insert('users', [
                'user' => $user,
                'nama' => $nama,
                'email' => $email,
                'pass' => md5($password),
                'role' => 'penjual',
                'aktif' => 1,
            ]);
            $uid = $db->lastInsertId();

            $db->insert('penjual', [
                'user_id' => $uid,
                'nama_kios' => $kios,
                'nomor_kios' => $nomor,
                'status_kios' => 'buka',
                'status_verifikasi' => 'menunggu',
            ]);

            $pdo->commit();
            flash('Pendaftaran stan berhasil dikirim. Akun dapat digunakan setelah disetujui admin.', 'success');
            header("Location: ./");
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Username atau Email sudah terdaftar.';
        }
    }
}

$assetPrefix = './';
$pageTitle = 'KantinGo | Daftar Stan Kantin';
require_once __DIR__ . '/includes/lte-head.php';
?>
  <body class="register-page bg-body-secondary">
    <main class="register-box">
      <div class="register-logo">
        <a href="./"><b>KantinGo</b></a>
      </div>
      <div class="card">
        <div class="card-body register-card-body">
          <p class="register-box-msg">Daftarkan Stan Kantin Baru</p>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
          <?php endif; ?>

          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />

            <div class="input-group mb-3">
              <input type="text" class="form-control" name="nama" placeholder="Nama Pemilik" value="<?= e($_POST['nama'] ?? '') ?>" required />
              <div class="input-group-text"><span class="bi bi-person"></span></div>
            </div>
            <div class="input-group mb-3">
              <input type="text" class="form-control" name="user" placeholder="Username Login" value="<?= e($_POST['user'] ?? '') ?>" required />
              <div class="input-group-text"><span class="bi bi-person-badge"></span></div>
            </div>
            <div class="input-group mb-3">
              <input type="email" class="form-control" name="email" placeholder="Email Login" value="<?= e($_POST['email'] ?? '') ?>" required />
              <div class="input-group-text"><span class="bi bi-envelope"></span></div>
            </div>
            <div class="input-group mb-3">
              <input type="password" class="form-control" name="password" placeholder="Password (min. 6 karakter)" minlength="6" required />
              <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>
            </div>
            <div class="input-group mb-3">
              <input type="text" class="form-control" name="nama_kios" placeholder="Nama Stan / Kios" value="<?= e($_POST['nama_kios'] ?? '') ?>" required />
              <div class="input-group-text"><span class="bi bi-shop"></span></div>
            </div>
            <div class="input-group mb-3">
              <input type="text" class="form-control" name="nomor_kios" placeholder="Nomor Stan (cth: Stan 05)" value="<?= e($_POST['nomor_kios'] ?? '') ?>" />
              <div class="input-group-text"><span class="bi bi-hash"></span></div>
            </div>

            <div class="d-grid gap-2 mb-3">
              <button type="submit" class="btn btn-primary">Kirim Pendaftaran</button>
            </div>
          </form>

          <a href="./" class="text-center d-block">Kembali ke Halaman Login</a>
        </div>
      </div>
    </main>
<?php require_once __DIR__ . '/includes/lte-scripts.php'; ?>
  </body>
</html>
