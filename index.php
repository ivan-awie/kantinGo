<?php
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['login']) && !empty($_SESSION['role'])) {
    $r = $_SESSION['role'];
    if ($r === 'admin') {
        header("Location: ./admin/index.php");
        exit;
    } elseif ($r === 'penjual') {
        header("Location: ./vendor/index.php");
        exit;
    } elseif ($r === 'mahasiswa') {
        header("Location: ./customer/index.php");
        exit;
    }
}

$loginError = '';

if (isset($_POST['clogin'])) {
    $tuser = trim($_POST['tuser'] ?? '');
    $tpass = $_POST['tpass'] ?? '';

    $db = new Database();

    // Ambil data user berdasarkan username (`user`) atau `email`
    $rows = $db->sql("SELECT * FROM users WHERE (user = ? OR email = ?) LIMIT 1", [$tuser, $tuser]);
    $userData = $rows[0] ?? false;

    $validPass = false;
    if ($userData) {
        $storedPass = (string) ($userData['pass'] ?? $userData['password'] ?? '');
        $validPass = ($storedPass === md5($tpass)) || password_verify($tpass, $storedPass);
    }

    if ($userData && (int) $userData['aktif'] === 1 && $validPass) {
        $role = strtolower(trim($userData['role']));

        if ($role === 'penjual') {
            $penjual = $db->get('penjual', ['user_id' => $userData['user_id']]);
            if (!$penjual || $penjual['status_verifikasi'] !== 'disetujui') {
                $loginError = 'Akun penjual masih menunggu persetujuan admin atau ditolak.';
            }
        }

        if ($loginError === '') {
            session_regenerate_id(true);

            // Simpan data sesi login (pola SIAKAD + data user lengkap)
            $_SESSION['login'] = true;
            $_SESSION['id']    = $userData['user_id'];
            $_SESSION['user']  = $userData['user'];
            $_SESSION['nama']  = $userData['nama'];
            $_SESSION['email'] = $userData['email'];
            $_SESSION['role']  = $role;
            $_SESSION[$role]   = true;
            $_SESSION['auth_user'] = [
                'user_id' => (int) $userData['user_id'],
                'user'    => $userData['user'],
                'nama'    => $userData['nama'],
                'email'   => $userData['email'],
                'role'    => $role,
            ];

            if ($role === 'admin') {
                header("Location: ./admin/index.php");
                exit;
            } elseif ($role === 'penjual') {
                header("Location: ./vendor/index.php");
                exit;
            } elseif ($role === 'mahasiswa') {
                header("Location: ./customer/index.php");
                exit;
            } else {
                $loginError = 'Role pengguna tidak valid!';
            }
        }
    } else {
        $loginError = 'Username / Email atau Password salah, atau akun nonaktif!';
    }
}

$assetPrefix = './';
$pageTitle = 'KantinGo | Login Page';
require_once __DIR__ . '/includes/lte-head.php';
?>
  <body class="login-page bg-body-secondary">
    <main class="login-box">
      <h1 class="login-logo">
        <a href="./"><b>KantinGo</b></a>
      </h1>
      <!-- /.login-logo -->
      <div class="card">
        <div class="card-body login-card-body">
          <p class="login-box-msg">Masukan Username dan Password</p>

          <?php show_flash(); ?>
          <?php if ($loginError !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <?= e($loginError) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php endif; ?>

          <form action="./" method="post">
            <label class="visually-hidden" for="loginUser">Username atau Email</label>
            <div class="input-group mb-3">
              <input
                id="loginUser"
                type="text"
                class="form-control"
                placeholder="Username atau Email"
                name="tuser"
                value="<?= e($_POST['tuser'] ?? '') ?>"
                required
              />
              <div class="input-group-text">
                <span class="bi bi-people"></span>
              </div>
            </div>
            <label class="visually-hidden" for="loginPassword">Password</label>
            <div class="input-group mb-3">
              <input
                id="loginPassword"
                type="password"
                class="form-control"
                placeholder="Password"
                name="tpass"
                required
              />
              <div class="input-group-text">
                <span class="bi bi-lock-fill"></span>
              </div>
            </div>
            <!--begin::Row-->
            <div class="row">
              <div class="col-8">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" value="" id="flexCheckDefault" />
                  <label class="form-check-label" for="flexCheckDefault"> Ingat saya</label>
                </div>
              </div>
              <!-- /.col -->
              <div class="col-4">
                <div class="d-grid gap-2">
                  <input type="submit" class="btn btn-primary" name="clogin" value="Masuk" />
                </div>
              </div>
              <!-- /.col -->
            </div>
            <!--end::Row-->
          </form>

          <hr class="my-3" />
          <p class="mb-1">
            <a href="./register.php">Mendaftar Mahasiswa Baru</a>
          </p>
          <p class="mb-0">
            <a href="./vendor-register.php" class="text-center">Daftarkan Stan Kantin</a>
          </p>
        </div>
        <!-- /.login-card-body -->
      </div>
    </main>
    <!-- /.login-box -->
<?php require_once __DIR__ . '/includes/lte-scripts.php'; ?>
  </body>
</html>
