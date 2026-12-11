<?php
$assetPrefix = $assetPrefix ?? '../';
$u = current_user();
$notifList = [];
$unreadCount = 0;
if ($u && isset($db)) {
    $notifList = $db->sql("SELECT * FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC LIMIT 5", [$u['user_id']]);
    $unreadCount = $db->countWhere('notifikasi', ['user_id' => $u['user_id'], 'dibaca' => 0]);
}
$roleLabel = match ($u['role'] ?? '') {
    'admin' => 'Administrator',
    'penjual' => 'Penjual / Stan',
    'mahasiswa' => 'Mahasiswa',
    default => 'Pengguna',
};
?>
          <!--begin::End Navbar Links-->
          <ul class="navbar-nav ms-auto">
            <?php if (($u['role'] ?? '') === 'mahasiswa'): ?>
            <li class="nav-item">
              <a class="nav-link" href="./?page=cart" aria-label="Keranjang">
                <i class="bi bi-cart3"></i>
                <?php if (cart_count() > 0): ?>
                <span class="navbar-badge badge text-bg-success"><?= cart_count() ?></span>
                <?php endif; ?>
              </a>
            </li>
            <?php endif; ?>

            <!--begin::Notifications Dropdown Menu-->
            <li class="nav-item dropdown">
              <a
                class="nav-link"
                data-bs-toggle="dropdown"
                href="#"
                aria-label="Notifikasi"
              >
                <i class="bi bi-bell-fill"></i>
                <?php if ($unreadCount > 0): ?>
                <span class="navbar-badge badge text-bg-warning"><?= $unreadCount ?></span>
                <?php endif; ?>
              </a>
              <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                <span class="dropdown-item dropdown-header"><?= $unreadCount ?> Notifikasi Baru</span>
                <div class="dropdown-divider"></div>
                <?php if ($notifList): ?>
                  <?php foreach ($notifList as $nf): ?>
                  <a href="<?= ($u['role'] ?? '') === 'mahasiswa' ? './?page=orders' : (($u['role'] ?? '') === 'penjual' ? './?page=orders' : './?page=transactions') ?>" class="dropdown-item">
                    <div class="text-truncate fw-semibold"><i class="bi bi-info-circle me-1"></i> <?= e($nf['judul']) ?></div>
                    <div class="fs-7 text-secondary text-truncate"><?= e($nf['pesan']) ?></div>
                  </a>
                  <div class="dropdown-divider"></div>
                  <?php endforeach; ?>
                <?php else: ?>
                  <span class="dropdown-item text-secondary fs-7 text-center">Belum ada notifikasi</span>
                  <div class="dropdown-divider"></div>
                <?php endif; ?>
                <a href="./" class="dropdown-item dropdown-footer">Ke Dashboard</a>
              </div>
            </li>
            <!--end::Notifications Dropdown Menu-->

            <!--begin::Fullscreen Toggle-->
            <li class="nav-item">
              <a
                class="nav-link"
                href="#"
                data-lte-toggle="fullscreen"
                aria-label="Toggle fullscreen"
              >
                <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none"></i>
              </a>
            </li>
            <!--end::Fullscreen Toggle-->

            <!--begin::Color Mode Toggle (#6010)-->
            <li class="nav-item dropdown">
              <a
                class="nav-link"
                href="#"
                id="bd-theme"
                aria-label="Toggle color scheme"
                data-bs-toggle="dropdown"
                aria-expanded="false"
              >
                <i class="bi bi-sun-fill" data-lte-theme-icon="light"></i>
                <i class="bi bi-moon-fill d-none" data-lte-theme-icon="dark"></i>
                <i class="bi bi-circle-half d-none" data-lte-theme-icon="auto"></i>
              </a>
              <ul
                class="dropdown-menu dropdown-menu-end"
                aria-labelledby="bd-theme"
                style="--bs-dropdown-min-width: 8rem"
              >
                <li>
                  <button
                    type="button"
                    class="dropdown-item d-flex align-items-center"
                    data-bs-theme-value="light"
                    aria-pressed="false"
                  >
                    <i class="bi bi-sun-fill me-2"></i>
                    Light
                    <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li>
                  <button
                    type="button"
                    class="dropdown-item d-flex align-items-center"
                    data-bs-theme-value="dark"
                    aria-pressed="false"
                  >
                    <i class="bi bi-moon-fill me-2"></i>
                    Dark
                    <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li>
                  <button
                    type="button"
                    class="dropdown-item d-flex align-items-center active"
                    data-bs-theme-value="auto"
                    aria-pressed="true"
                  >
                    <i class="bi bi-circle-half me-2"></i>
                    Auto
                    <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
              </ul>
            </li>
            <!--end::Color Mode Toggle-->

            <!--begin::User Menu Dropdown-->
            <li class="nav-item dropdown user-menu">
              <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                <img
                  src="<?= e($assetPrefix) ?>assets/img/user2-160x160.jpg"
                  class="user-image rounded-circle shadow"
                  alt="<?= e($u['nama'] ?? 'User') ?>"
                />
                <span class="d-none d-xl-inline"><?= e($u['nama'] ?? 'User') ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                <!--begin::User Image-->
                <li class="user-header text-bg-primary">
                  <img
                    src="<?= e($assetPrefix) ?>assets/img/user2-160x160.jpg"
                    class="rounded-circle shadow"
                    alt="<?= e($u['nama'] ?? 'User') ?>"
                  />
                  <p>
                    <?= e($u['nama'] ?? 'User') ?> - <?= e($roleLabel) ?>
                    <small>@<?= e($u['user'] ?? '') ?></small>
                  </p>
                </li>
                <!--end::User Image-->
                <!--begin::Menu Footer-->
                <li class="user-footer">
                  <a href="./" class="btn btn-outline-secondary">Dashboard</a>
                  <a href="<?= e($assetPrefix) ?>logout.php" class="btn btn-outline-danger float-end">Keluar</a>
                </li>
                <!--end::Menu Footer-->
              </ul>
            </li>
            <!--end::User Menu Dropdown-->
          </ul>
          <!--end::End Navbar Links-->
