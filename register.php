<?php
require_once __DIR__ . '/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $user  = trim($_POST['user'] ?? '');
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nim   = trim($_POST['nim'] ?? '');
    $tel   = trim($_POST['telepon'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (strlen($pass) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($user === '' || $nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $nim === '') {
        $error = 'Lengkapi username, nama, email valid, dan NIM dengan benar.';
    } else {
        $db = new Database();
        $pdo = $db->pdo();
        try {
            $pdo->beginTransaction();

            $db->insert('users', [
                'user' => $user,
                'nama' => $nama,
                'email' => $email,
                'pass' => md5($pass),
                'role' => 'mahasiswa',
                'aktif' => 1,
            ]);
            $uid = $db->lastInsertId();

            $db->insert('mahasiswa', [
                'user_id' => $uid,
                'nim' => $nim,
                'nomor_telepon' => $tel,
            ]);

            $pdo->commit();
            flash('Pendaftaran mahasiswa berhasil. Silakan masuk dengan username atau email Anda.', 'success');
            header("Location: ./");
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Username, Email, atau NIM sudah terdaftar.';
        }
    }
}

$assetPrefix = './';
$pageTitle = 'KantinGo | Daftar Mahasiswa';
require_once __DIR__ . '/includes/lte-head.php';
?>
  <body class="register-page bg-body-secondary">
    <main class="register-box">
      <div class="register-logo">
        <a href="./"><b>KantinGo</b></a>
      </div>
      <div class="card">
        <div class="card-body register-card-body">
          <p class="register-box-msg">Pendaftaran Akun Mahasiswa</p>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
          <?php endif; ?>

          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />

            <div class="input-group mb-3">
              <input type="text" class="form-control" name="nama" placeholder="Nama Lengkap" value="<?= e($_POST['nama'] ?? '') ?>" required />
              <div class="input-group-text"><span class="bi bi-person"></span></div>
            </div>
            <div class="input-group mb-3">
              <input type="text" class="form-control" name="user" placeholder="Username" value="<?= e($_POST['user'] ?? '') ?>" required />
              <div class="input-group-text"><span class="bi bi-person-badge"></span></div>
            </div>
            <div class="input-group mb-3">
              <input type="email" class="form-control" name="email" placeholder="Email" value="<?= e($_POST['email'] ?? '') ?>" required />
              <div class="input-group-text"><span class="bi bi-envelope"></span></div>
            </div>
            <div class="input-group mb-3">
              <input type="text" class="form-control" name="nim" placeholder="NIM" value="<?= e($_POST['nim'] ?? '') ?>" required />
              <div class="input-group-text"><span class="bi bi-card-text"></span></div>
            </div>
            <div class="input-group mb-3">
              <input type="text" class="form-control" name="telepon" placeholder="Nomor Telepon (Opsional)" value="<?= e($_POST['telepon'] ?? '') ?>" />
              <div class="input-group-text"><span class="bi bi-telephone"></span></div>
            </div>
            <div class="input-group mb-3">
              <input type="password" class="form-control" name="password" placeholder="Password (min. 6 karakter)" minlength="6" required />
              <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>
            </div>

            <div class="d-grid gap-2 mb-3">
              <button type="submit" class="btn btn-primary">Daftar Sekarang</button>
            </div>
          </form>

          <a href="./" class="text-center d-block">Sudah punya akun? Masuk di sini</a>
        </div>
      </div>
    </main>
<?php require_once __DIR__ . '/includes/lte-scripts.php'; ?>
  </body>
</html>
