<?php
declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', 'KantinGo');
}
if (!defined('BASE_URL')) {
    // Deteksi otomatis lokasi instalasi: root hosting (htdocs) atau subfolder (/kantingo).
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $applicationRoot = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
    $relativePath = '';
    if ($documentRoot !== '' && str_starts_with(
        str_replace('\\', '/', $applicationRoot) . '/',
        rtrim(str_replace('\\', '/', $documentRoot), '/') . '/'
    )) {
        $relativePath = substr(
            str_replace('\\', '/', $applicationRoot),
            strlen(rtrim(str_replace('\\', '/', $documentRoot), '/'))
        );
    }
    $httpsEnabled = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $httpsEnabled ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('BASE_URL', $scheme . '://' . $host . rtrim($relativePath, '/'));
}
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

date_default_timezone_set('Asia/Jakarta');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function redirect(string $path): never
{
    if (preg_match('/^https?:\/\//i', $path)) {
        header('Location: ' . $path);
    } elseif (str_starts_with($path, './') || str_starts_with($path, '../')) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . BASE_URL . $path);
    }
    exit;
}

function js_redirect(string $url): never
{
    echo '<script>window.location.assign(' . json_encode($url) . ');</script>';
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function show_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">'
            . e($f['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            . '</div>';
    }
}

function current_user(): ?array
{
    return $_SESSION['auth_user'] ?? null;
}

function require_login(): void
{
    if (!current_user() || empty($_SESSION['login'])) {
        flash('Silakan login terlebih dahulu.', 'warning');
        redirect('/');
    }
}

function require_role(string $role): void
{
    require_login();
    if ((current_user()['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('403 - Akses ditolak.');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!$token || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
            http_response_code(419);
            exit('Token keamanan tidak valid. Muat ulang halaman.');
        }
    }
}

function cart_count(): int
{
    return array_sum(array_map(fn($x) => (int) ($x['qty'] ?? 0), $_SESSION['cart'] ?? []));
}

function status_pesanan_badge(string $status): string
{
    return match ($status) {
        'menunggu_pembayaran' => '<span class="badge text-bg-secondary">Menunggu Pembayaran</span>',
        'menunggu' => '<span class="badge text-bg-info">Menunggu Konfirmasi</span>',
        'diproses' => '<span class="badge text-bg-warning">Diproses</span>',
        'siap_diambil' => '<span class="badge text-bg-primary">Siap Diambil</span>',
        'selesai' => '<span class="badge text-bg-success">Selesai</span>',
        'dibatalkan' => '<span class="badge text-bg-danger">Dibatalkan</span>',
        default => '<span class="badge text-bg-light">' . e($status) . '</span>',
    };
}

function status_pembayaran_badge(string $status): string
{
    return match ($status) {
        'paid' => '<span class="badge text-bg-success">Lunas</span>',
        'pending' => '<span class="badge text-bg-warning">Belum Lunas</span>',
        'failed' => '<span class="badge text-bg-danger">Gagal / Batal</span>',
        'refunded' => '<span class="badge text-bg-info">Refund</span>',
        default => '<span class="badge text-bg-secondary">' . e($status) . '</span>',
    };
}

function metode_pembayaran_badge(string $jenis, ?string $metode = null): string
{
    if ($jenis === 'tunai') {
        return '<span class="badge text-bg-dark"><i class="bi bi-cash-coin me-1"></i>Tunai</span>';
    }
    $label = $metode && $metode !== 'midtrans' ? 'Midtrans (' . strtoupper($metode) . ')' : 'Midtrans';
    return '<span class="badge text-bg-primary"><i class="bi bi-credit-card me-1"></i>' . e($label) . '</span>';
}
