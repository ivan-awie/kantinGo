<?php
require_once dirname(__DIR__) . '/config.php';

function midtrans_base_url(): string
{
    return MIDTRANS_IS_PRODUCTION ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
}

function midtrans_api(string $endpoint, array $payload): array
{
    if (strpos(MIDTRANS_SERVER_KEY, 'GANTI_DENGAN') !== false) {
        throw new RuntimeException('Isi MIDTRANS_SERVER_KEY di config.php terlebih dahulu.');
    }
    $ch = curl_init(midtrans_base_url() . $endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_USERPWD => MIDTRANS_SERVER_KEY . ':',
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 30,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false) {
        throw new RuntimeException('Koneksi Midtrans gagal: ' . $err);
    }
    $data = json_decode($body, true);
    if ($code < 200 || $code >= 300) {
        throw new RuntimeException($data['error_messages'][0] ?? 'Midtrans API error HTTP ' . $code);
    }
    return $data ?? [];
}
