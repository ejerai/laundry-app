<?php
/**
 * Aksi: majukan status pesanan ke tahap berikutnya.
 * Dipanggil POST dari tombol "Konfirmasi tahap" di dashboard admin.
 * Mengubah order_steps.completed → 1 dan update orders.status.
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['order_id'])) {
    header('Location: index.php');
    exit;
}

$orderId = (int)$_POST['order_id'];

// Cari step berikutnya yang belum selesai
$step = db()->prepare("SELECT * FROM order_steps WHERE order_id=? AND completed=0 ORDER BY step_order ASC LIMIT 1");
$step->execute([$orderId]);
$step = $step->fetch();

if (!$step) {
    $_SESSION['flash'] = ['title' => 'Tidak ada tahap tersisa', 'desc' => 'Pesanan sudah selesai sebelumnya.'];
    header('Location: index.php');
    exit;
}

// Tandai completed
$now = date('Y-m-d H:i:s');
db()->prepare("UPDATE order_steps SET completed=1, completed_at=? WHERE id=?")->execute([$now, $step['id']]);

// Update orders.status ke status_key step ini
$newStatus = $step['status_key'];
db()->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$newStatus, $orderId]);

// Ambil info invoice & status bayar untuk toast
$stmtO = db()->prepare("SELECT invoice, payment_status FROM orders WHERE id=?");
$stmtO->execute([$orderId]);
$order = $stmtO->fetch();
$inv = $order ? $order['invoice'] : '#' . $orderId;

if ($newStatus === 'Selesai') {
    if (($order['payment_status'] ?? 'pending') !== 'paid') {
        $_SESSION['flash'] = ['title' => "Pesanan $inv selesai dicuci", 'desc' => 'Laundry siap diserahkan. Pesanan ini masih "Bayar Nanti" — jangan lupa tagih & tandai lunas saat pelanggan ambil/bayar.'];
    } else {
        $_SESSION['flash'] = ['title' => "Pesanan $inv ditandai selesai", 'desc' => 'Pesanan telah diserahkan ke pelanggan.'];
    }
} else {
    $_SESSION['flash'] = ['title' => "Pesanan $inv diperbarui", 'desc' => "Notifikasi terkirim ke pelanggan: status kini \"{$step['label']}\"."];
}

// Redirect kembali ke halaman asal
$ref = $_SERVER['HTTP_REFERER'] ?? 'index.php';
header("Location: $ref");
exit;
