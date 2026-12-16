<?php
declare(strict_types=1);

// Konfigurasi PEMANGGILAN CSS/JS SAJA. File aset tetap berada di folder /assets.
require_once __DIR__ . '/app.php';

/** Membuat URL aset lokal dan otomatis mengubah versi saat file diperbarui. */
function asset_url(string $relativePath): string
{
    $relativePath = str_replace('\\', '/', trim($relativePath));
    $relativePath = ltrim($relativePath, '/');

    if ($relativePath === '' || strpos($relativePath, '..') !== false) {
        throw new InvalidArgumentException('Path aset tidak valid.');
    }

    $diskPath = BASE_PATH . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($diskPath)) {
        $version = (string) filemtime($diskPath);
    } else {
        // Memudahkan membedakan file aset yang hilang dari masalah database.
        error_log('[KantinGo][ASSET] File aset tidak ditemukan: ' . $diskPath);
        $version = 'missing';
    }
    $urlPath = implode('/', array_map('rawurlencode', explode('/', $relativePath)));

    return rtrim(BASE_URL, '/') . '/' . $urlPath . '?v=' . rawurlencode($version);
}

function css_asset(string $file): string
{
    return asset_url('assets/css/' . ltrim($file, '/'));
}

function js_asset(string $file): string
{
    return asset_url('assets/js/' . ltrim($file, '/'));
}
