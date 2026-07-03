<?php
/**
 * Midtrans Notification Handler (Webhook)
 * URL: http://localhost/alle-laundry/midtrans_notify.php
 * Daftarkan URL ini di Midtrans Dashboard → Settings → Payment Notification URL
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/midtrans.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['order_id'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid payload']);
    exit;
}

// Verifikasi signature
$orderId    = $data['order_id'];
$statusCode = $data['status_code'];
$grossAmt   = $data['gross_amount'];
$serverKey  = MIDTRANS_SERVER_KEY;
$signature  = hash('sha512', $orderId . $statusCode . $grossAmt . $serverKey);

if ($signature !== ($data['signature_key'] ?? '')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid signature']);
    exit;
}

$txStatus    = $data['transaction_status'];
$fraudStatus = $data['fraud_status'] ?? 'accept';

$stmt = db()->prepare("SELECT * FROM orders WHERE invoice = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Order not found']);
    exit;
}

if (in_array($txStatus, ['capture', 'settlement'])) {
    if ($txStatus === 'capture' && $fraudStatus !== 'accept') {
        db()->prepare("UPDATE orders SET payment_status='failed' WHERE id=?")->execute([$order['id']]);
    } else {
        if ($order['payment_status'] !== 'paid') {
            db()->prepare("UPDATE orders SET payment_status='paid', paid_at=NOW() WHERE id=?")->execute([$order['id']]);
            // Beri poin
            $pts = points_from_total((int)$order['total_price']);
            if ($pts > 0) {
                db()->prepare("UPDATE users SET points = points + ? WHERE id=?")->execute([$pts, $order['user_id']]);
                db()->prepare("INSERT INTO point_history (user_id,description,amount) VALUES (?,?,?)")
                    ->execute([$order['user_id'], "Transaksi Laundry ($orderId)", $pts]);
            }
        }
    }
} elseif (in_array($txStatus, ['deny', 'cancel', 'expire'])) {
    db()->prepare("UPDATE orders SET payment_status='failed' WHERE id=?")->execute([$order['id']]);
} elseif ($txStatus === 'pending') {
    db()->prepare("UPDATE orders SET payment_status='pending' WHERE id=?")->execute([$order['id']]);
}

echo json_encode(['status' => 'ok']);
