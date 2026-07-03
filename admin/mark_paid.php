<?php
/**
 * Aksi: tandai pesanan sebagai LUNAS secara manual.
 * Dipakai saat customer memilih "Bayar Nanti" lalu membayar tunai di toko,
 * sehingga pembayarannya tidak lewat Midtrans online.
 * Dipanggil POST dari tombol "Tandai Lunas (Cash)" di halaman Pesanan admin.
 */
require_once __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['order_id'])) {
    header('Location: orders.php');
    exit;
}

$orderId = (int)$_POST['order_id'];

$stmt = db()->prepare("SELECT * FROM orders WHERE id=?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['flash'] = ['title' => 'Pesanan tidak ditemukan', 'desc' => 'Order tidak valid.'];
    header('Location: orders.php');
    exit;
}

if ($order['payment_status'] === 'paid') {
    // Sudah lunas sebelumnya (mis. lewat Midtrans) — jangan diproses dua kali,
    // supaya poin reward tidak diberikan dobel.
    $_SESSION['flash'] = ['title' => 'Pesanan sudah lunas', 'desc' => "Invoice {$order['invoice']} sebelumnya sudah dibayar."];
    header('Location: orders.php');
    exit;
}

// 1. Tandai lunas
db()->prepare("UPDATE orders SET payment_status='paid', paid_at=NOW() WHERE id=?")->execute([$orderId]);

// 2. Tandai voucher terpakai (kalau pesanan ini pakai voucher reward point)
if (!empty($order['user_voucher_id'])) {
    db()->prepare("UPDATE user_vouchers SET used=1, used_order_id=?, used_at=NOW() WHERE id=? AND used=0")
        ->execute([$orderId, $order['user_voucher_id']]);
}

// 3. Beri poin reward — dihitung dari akumulasi total belanja pelanggan,
//    sama persis seperti alur pembayaran online di payment_finish.php
$pts = award_points_for_payment($order['user_id'], (int)$order['total_price'], "Transaksi Laundry ({$order['invoice']})");

$_SESSION['flash'] = [
    'title' => "Pesanan {$order['invoice']} ditandai lunas",
    'desc'  => 'Pembayaran cash dicatat. Pelanggan mendapat ' . number_format($pts, 0, ',', '.') . ' poin reward.',
];

$ref = $_SERVER['HTTP_REFERER'] ?? 'orders.php';
header("Location: $ref");
exit;
