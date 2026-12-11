<?php require_once __DIR__ . '/bootstrap.php'; $user = current_user(); ?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? APP_NAME) ?> | <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top">
 <div class="container"><a class="navbar-brand fw-bold text-success" href="<?= BASE_URL ?>/">🥗 AntriNO</a>
 <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
 <div class="collapse navbar-collapse" id="nav"><div class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
 <a class="nav-link" href="<?= BASE_URL ?>/">Jelajahi Menu</a><a class="nav-link" href="<?= BASE_URL ?>/vendor-register.php">Daftar Stan</a>
 <?php if ($user && $user['role']==='mahasiswa'): ?>
 <a class="nav-link" href="<?= BASE_URL ?>/customer/cart.php">Keranjang <span class="badge bg-success"><?= cart_count() ?></span></a>
 <a class="nav-link" href="<?= BASE_URL ?>/customer/orders.php">Pesanan Saya</a>
 <?php elseif ($user && $user['role']==='penjual'): ?>
 <a class="nav-link" href="<?= BASE_URL ?>/vendor/">Dashboard Penjual</a>
 <?php elseif ($user && $user['role']==='admin'): ?>
 <a class="nav-link" href="<?= BASE_URL ?>/admin/">Dashboard Admin</a>
 <?php endif; ?>
 <?php if ($user): ?><span class="nav-link text-secondary small"><?= e($user['nama']) ?></span><a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/auth/logout.php">Keluar</a>
 <?php else: ?><a class="btn btn-outline-success btn-sm" href="<?= BASE_URL ?>/login.php">Masuk</a><a class="btn btn-success btn-sm" href="<?= BASE_URL ?>/register.php">Daftar</a><?php endif; ?>
 </div></div></div>
</nav>
<main class="container py-4">
<?php show_flash(); ?>
