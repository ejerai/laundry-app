<?php
/**
 * Halaman redirect setelah pembayaran Midtrans Snap.
 * Mengecek status via API dan update database.
 */
$active = 'transactions';
$page_title = 'Status Pembayaran';
require_once __DIR__ . '/../includes/cust_top.php';
require_once __DIR__ . '/../config/midtrans.php';

$invoice = $_GET['order_id'] ?? '';
$statusParam = $_GET['status'] ?? '';

$order = null;
if ($invoice) {
    $stmt = db()->prepare("SELECT * FROM orders WHERE invoice=? AND user_id=?");
    $stmt->execute([$invoice, $user['id']]);
    $order = $stmt->fetch();
}

if (!$order) {
    $_SESSION['flash'] = ['title' => 'Pesanan tidak ditemukan', 'desc' => 'Invoice tidak valid.'];
    header('Location: transactions.php');
    exit;
}

if ($statusParam === 'free' && $order['payment_status'] === 'paid') {
    // ===== Kasus 1: pesanan gratis penuh (voucher menutupi semua biaya) =====
    // order.php sudah menandai payment_status='paid' & voucher 'used' sebelum redirect ke sini.
    // Di sini kita cuma perlu kasih poin reward, sekali saja.
    $alreadyHasHistory = db()->prepare("SELECT id FROM point_history WHERE description=?");
    $alreadyHasHistory->execute(["Transaksi Laundry ($invoice)"]);
    if (!$alreadyHasHistory->fetch()) {
        award_points_for_payment($order['user_id'], (int)$order['total_price'], "Transaksi Laundry ($invoice)");
    }
    $isPaid = true;
    $isPending = false;
    $isFailed = false;
} else {
    // ===== Kasus 2: pembayaran lewat Midtrans (normal) =====
    // Cek status real via Midtrans API
    $midStatus = midtrans_check_status($invoice);
    $txStatus = $midStatus['transaction_status'] ?? '';
    $fraudStatus = $midStatus['fraud_status'] ?? 'accept';

    $paymentSuccess = false;
    if (in_array($txStatus, ['capture', 'settlement'])) {
        if ($txStatus === 'capture' && $fraudStatus !== 'accept') {
            // fraud
        } else {
            $paymentSuccess = true;
        }
    }

    if ($paymentSuccess && $order['payment_status'] !== 'paid') {
        db()->prepare("UPDATE orders SET payment_status='paid', paid_at=NOW() WHERE id=?")->execute([$order['id']]);
        // Tandai voucher sebagai terpakai (kalau order ini pakai voucher)
        if (!empty($order['user_voucher_id'])) {
            db()->prepare("UPDATE user_vouchers SET used=1, used_order_id=?, used_at=NOW() WHERE id=? AND used=0")
                ->execute([$order['id'], $order['user_voucher_id']]);
        }
        // Beri poin — dihitung dari akumulasi total belanja, setelah dikurangi diskon voucher
        award_points_for_payment($order['user_id'], (int)$order['total_price'], "Transaksi Laundry ($invoice)");
        $order['payment_status'] = 'paid';
    } elseif ($txStatus === 'deny' || $txStatus === 'cancel' || $txStatus === 'expire') {
        db()->prepare("UPDATE orders SET payment_status='failed' WHERE id=?")->execute([$order['id']]);
        $order['payment_status'] = 'failed';
    }

    $isPaid = ($order['payment_status'] === 'paid');
    $isPending = ($order['payment_status'] === 'pending');
    $isFailed = ($order['payment_status'] === 'failed');
}
?>

<div style="max-width:520px;margin:0 auto;text-align:center">
  <div class="card" style="padding:36px">
    <?php if ($isPaid): ?>
      <div style="width:72px;height:72px;border-radius:50%;background:var(--success-bg);display:grid;place-items:center;margin:0 auto 18px">
        <i data-lucide="check-circle-2" style="width:36px;height:36px;color:var(--success)"></i>
      </div>
      <?php if ($statusParam === 'free'): ?>
        <h2 class="font-display" style="font-size:22px;color:var(--success)">Pesanan Berhasil — Gratis!</h2>
        <p style="color:var(--muted-foreground);margin:8px 0 20px">Voucher Anda menutupi seluruh biaya. Tidak ada pembayaran yang diperlukan.</p>
      <?php else: ?>
        <h2 class="font-display" style="font-size:22px;color:var(--success)">Pembayaran Berhasil!</h2>
        <p style="color:var(--muted-foreground);margin:8px 0 20px">Terima kasih! Pesanan Anda sedang diproses.</p>
      <?php endif; ?>
    <?php elseif ($isPending): ?>
      <div style="width:72px;height:72px;border-radius:50%;background:var(--warning-bg);display:grid;place-items:center;margin:0 auto 18px">
        <i data-lucide="clock" style="width:36px;height:36px;color:var(--warning)"></i>
      </div>
      <h2 class="font-display" style="font-size:22px;color:var(--warning)">Menunggu Pembayaran</h2>
      <p style="color:var(--muted-foreground);margin:8px 0 20px">Selesaikan pembayaran untuk melanjutkan proses pesanan.</p>
    <?php else: ?>
      <div style="width:72px;height:72px;border-radius:50%;background:rgba(220,38,38,.1);display:grid;place-items:center;margin:0 auto 18px">
        <i data-lucide="x-circle" style="width:36px;height:36px;color:var(--destructive)"></i>
      </div>
      <h2 class="font-display" style="font-size:22px;color:var(--destructive)">Pembayaran Gagal</h2>
      <p style="color:var(--muted-foreground);margin:8px 0 20px">Pembayaran tidak berhasil. Silakan coba lagi.</p>
    <?php endif; ?>

    <!-- Detail pesanan -->
    <div style="background:var(--muted);border-radius:12px;padding:18px;text-align:left;margin-bottom:20px">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px">
        <div class="order-icon"><i data-lucide="shirt"></i></div>
        <div>
          <div style="font-weight:700;font-family:'Plus Jakarta Sans',sans-serif"><?= e($order['invoice']) ?></div>
          <div style="font-size:13px;color:var(--muted-foreground)"><?= e($order['service_label']) ?> • <?= $order['qty'] ?> <?= $order['service_code'] === 'kiloan' ? 'kg' : 'pcs' ?></div>
        </div>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px">
        <span style="color:var(--muted-foreground)">Tanggal</span>
        <span><?= fmt_dt($order['created_at']) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px">
        <span style="color:var(--muted-foreground)">Pengiriman</span>
        <span><?= $order['delivery'] === 'pickup' ? 'Antar-Jemput' : 'Datang ke Toko' ?></span>
      </div>
      <?php if (!empty($order['subtotal_price']) && $order['subtotal_price'] > $order['total_price']): ?>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px">
        <span style="color:var(--muted-foreground)">Subtotal</span>
        <span><?= rupiah($order['subtotal_price']) ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px">
        <span style="color:var(--success)">Voucher: <?= e($order['discount_label']) ?></span>
        <span style="color:var(--success);font-weight:700">− <?= rupiah($order['discount_amount']) ?></span>
      </div>
      <?php endif; ?>
      <div style="border-top:1px dashed var(--border);padding-top:10px;margin-top:10px;display:flex;justify-content:space-between">
        <span style="font-weight:700">Total Dibayar</span>
        <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;font-size:18px;color:var(--primary)"><?= rupiah($order['total_price']) ?></span>
      </div>
    </div>

    <p style="font-size:12px;color:var(--muted-foreground);margin-bottom:16px">
      Simpan struk ini sebagai bukti transaksi. Pantau status di Riwayat Transaksi.
    </p>

    <div style="display:flex;gap:10px">
      <a href="transactions.php" class="btn btn-hero" style="flex:1"><i data-lucide="receipt-text"></i> Lihat Riwayat</a>
      <a href="index.php" class="btn btn-outline" style="flex:1">Dashboard</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/cust_bottom.php'; ?>
