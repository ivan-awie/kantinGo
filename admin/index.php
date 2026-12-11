<?php
ob_start();
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
session_start();
if (!isset($_SESSION['admin'])) {
    header("location: ../");
    exit;
}
date_default_timezone_set("Asia/Jakarta");

require_once '../config.php';
$db = new Database();
$currentPage = $_GET['page'] ?? 'dashboard';
$pendingVendorCount = $db->countWhere('penjual', ['status_verifikasi' => 'menunggu']);

$assetPrefix = '../';
$pageTitle = 'KantinGo | Administrator';
require_once '../includes/lte-head.php';
?>
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <!--begin::App Wrapper-->
    <div class="app-wrapper">
      <!--begin::Header-->
      <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
          <ul class="navbar-nav">
            <li class="nav-item">
              <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle sidebar">
                <i class="bi bi-list"></i>
              </a>
            </li>
            <li class="nav-item d-none d-md-block">
              <a href="./" class="nav-link">Dashboard</a>
            </li>
            <li class="nav-item d-none d-md-block">
              <a href="./?page=transactions" class="nav-link">Transaksi</a>
            </li>
          </ul>
          <?php require_once '../includes/lte-navbar-right.php'; ?>
        </div>
      </nav>
      <!--end::Header-->

      <!--begin::Sidebar-->
      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
          <a href="./" class="brand-link">
            <img src="../assets/img/AdminLTELogo.png" alt="KantinGo Logo" class="brand-image opacity-75 shadow" />
            <span class="brand-text fw-light">KantinGo</span>
          </a>
        </div>
        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Main navigation">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false" id="navigation">
              <li class="nav-item">
                <a href="./" class="nav-link <?= $currentPage === 'dashboard' || $currentPage === '' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-speedometer2"></i>
                  <p>Dashboard</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=vendors" class="nav-link <?= $currentPage === 'vendors' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-shop"></i>
                  <p>
                    Kelola Stan Kantin
                    <?php if ($pendingVendorCount > 0): ?>
                      <span class="nav-badge badge text-bg-warning"><?= $pendingVendorCount ?></span>
                    <?php endif; ?>
                  </p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=categories" class="nav-link <?= $currentPage === 'categories' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-tags"></i>
                  <p>Kategori Menu</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=transactions" class="nav-link <?= $currentPage === 'transactions' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-receipt"></i>
                  <p>Monitoring Transaksi</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=settlement" class="nav-link <?= $currentPage === 'settlement' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-wallet2"></i>
                  <p>Settlement Penjual</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=reports" class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-bar-chart-line"></i>
                  <p>Laporan Omzet</p>
                </a>
              </li>
            </ul>

            <div class="p-3 mt-3 border-top border-secondary border-opacity-25">
              <label style="color: white">Ver 1.0</label>
            </div>
          </nav>
        </div>
      </aside>
      <!--end::Sidebar-->

      <!--begin::App Main-->
      <?php require_once 'route.php'; ?>
      <!--end::App Main-->

      <!--begin::Footer-->
      <footer class="app-footer">
        <div class="float-end d-none d-sm-inline">KantinGo - Click &amp; Collect</div>
        <strong>Copyright &copy; <?= date('Y') ?> <a href="./" class="text-decoration-none">KantinGo</a>.</strong>
        All rights reserved.
      </footer>
      <!--end::Footer-->
    </div>
    <!--end::App Wrapper-->
<?php require_once '../includes/lte-scripts.php'; ?>
  </body>
</html>
<?php ob_end_flush(); ?>
