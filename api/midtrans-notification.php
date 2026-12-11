<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/config/midtrans.php';

http_response_code(200);
header('Content-Type: application/json');

try {
    $raw = file_get_contents('php://input');
    $n = json_decode($raw, true);

    if (!$n || !is_array($n)) {
        throw new RuntimeException('Invalid payload');
    }

    $orderId   = $n['order_id'] ?? '';
    $status    = $n['transaction_status'] ?? '';
    $statusCode = $n['status_code'] ?? '';
    $type      = $n['payment_type'] ?? 'midtrans';
    $gross     = $n['gross_amount'] ?? '';
    $signature = $n['signature_key'] ?? '';

    $expected = hash('sha512', $orderId . $statusCode . $gross . MIDTRANS_SERVER_KEY);
    if (!hash_equals($expected, $signature)) {
        throw new RuntimeException('Invalid signature');
    }

    $fraud = $n['fraud_status'] ?? 'accept';
    $payment = 'pending';
    $orderStatus = 'menunggu_pembayaran';

    if ($status === 'capture' && $fraud === 'accept') {
        $payment = 'paid';
        $orderStatus = 'menunggu';
    } elseif ($status === 'settlement') {
        $payment = 'paid';
        $orderStatus = 'menunggu';
    } elseif (in_array($status, ['deny', 'expire', 'cancel'], true)) {
        $payment = 'failed';
        $orderStatus = 'dibatalkan';
    } elseif ($status === 'refund') {
        $payment = 'refunded';
        $orderStatus = 'dibatalkan';
    }

    $db = new Database();
    $order = $db->get('transaksi', ['kode_transaksi' => $orderId]);
    if (!$order) {
        throw new RuntimeException('Transaksi tidak ditemukan');
    }

    $updateData = [
        'jenis_pembayaran' => 'midtrans',
        'metode_pembayaran' => $type,
        'status_pembayaran' => $payment,
        'updated_at' => date('Y-m-d H:i:s'),
    ];
    if ($order['status_pesanan'] === 'menunggu_pembayaran' || $payment !== 'paid') {
        $updateData['status_pesanan'] = $orderStatus;
    }
    if ($payment === 'paid' && empty($order['waktu_bayar'])) {
        $updateData['waktu_bayar'] = date('Y-m-d H:i:s');
    }

    $db->save('transaksi', $updateData, ['transaksi_id' => $order['transaksi_id']]);

    $db->insert('pembayaran', [
        'transaksi_id' => $order['transaksi_id'],
        'provider' => 'midtrans',
        'provider_transaction_id' => $n['transaction_id'] ?? null,
        'status' => $payment,
        'nominal' => (int) round((float) $gross),
        'catatan' => 'Webhook Midtrans (' . $status . ')',
        'payload_json' => $raw,
    ]);

    if ($payment === 'paid') {
        $penjual = $db->get('penjual', ['penjual_id' => $order['penjual_id']]);
        if ($penjual) {
            $db->insert('notifikasi', [
                'user_id' => $penjual['user_id'],
                'judul' => 'Pesanan Lunas (Midtrans)',
                'pesan' => 'Pesanan ' . $orderId . ' telah dibayar via ' . strtoupper($type) . '.',
            ]);
        }
    }

    echo json_encode(['status' => 'ok']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
