<?php
$active = 'orders';
$page_title = 'Pesanan';
require_once __DIR__ . '/../includes/admin_top.php';

$orders = db()->query("SELECT o.*, u.name AS cust_name FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC")->fetchAll();
?>

<div class="page-head">
  <div>
    <h1 class="font-display">Semua Pesanan</h1>
    <p>Kelola dan lacak seluruh pesanan pelanggan.</p>
  </div>
</div>

<div class="card">
  <?php if (empty($orders)): ?>
    <div class="empty"><div class="empty__icon"><i data-lucide="inbox"></i></div><h3 class="font-display">Belum ada pesanan</h3></div>
  <?php else: ?>
  <table class="tbl">
    <thead><tr><th>Invoice</th><th>Pelanggan</th><th>Layanan</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o):
      $nextStep = db()->prepare("SELECT * FROM order_steps WHERE order_id=? AND completed=0 ORDER BY step_order LIMIT 1");
      $nextStep->execute([$o['id']]);
      $nextStep = $nextStep->fetch();

      $isPaid     = (($o['payment_status'] ?? 'pending') === 'paid');
      $isFinished = ($o['status'] === 'Selesai'); // semua tahap order_steps sudah completed
      // Proses cucian (Diterima→Dicuci→dst) boleh jalan terus, TIDAK menunggu pembayaran.
      // Tombol "Tandai Lunas (Cash)" baru muncul setelah laundry-nya selesai & memang belum dibayar.
      $needsCashPayment = $isFinished && !$isPaid;
    ?>
    <tr>
      <td style="font-weight:600"><?= e($o['invoice']) ?></td>
      <td><?= e($o['cust_name']) ?></td>
      <td><?= e($o['service_label']) ?> • <?= $o['qty'] ?> <?= $o['service_code'] === 'kiloan' ? 'kg' : 'pcs' ?></td>
      <td style="font-weight:700">
        <?= rupiah($o['total_price']) ?>
        <?php if (!empty($o['discount_amount']) && $o['discount_amount'] > 0): ?>
          <div style="font-size:10px;font-weight:400;color:var(--success)">Voucher: <?= e($o['discount_label']) ?> (− <?= rupiah($o['discount_amount']) ?>)</div>
        <?php endif; ?>
      </td>
      <td>
        <?php if ($isPaid): ?>
          <span class="badge badge--success" style="font-size:11px">✓ Lunas</span>
        <?php elseif (($o['payment_status'] ?? 'pending') === 'pending'): ?>
          <span class="badge badge--warning" style="font-size:11px">Bayar Nanti</span>
        <?php else: ?>
          <span class="badge" style="background:rgba(220,38,38,.1);color:var(--destructive);font-size:11px">Gagal</span>
        <?php endif; ?>
      </td>
      <td><span class="st <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
      <td style="font-size:12px;color:var(--muted-foreground)"><?= fmt_dt($o['created_at']) ?></td>
      <td>
        <?php if ($nextStep): ?>
        <!-- Masih ada tahap cucian berikutnya — boleh dilanjut walau belum dibayar -->
        <form method="post" action="advance.php" style="margin:0">
          <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
          <button type="submit" class="btn btn-hero" style="font-size:11px;padding:6px 10px"><i data-lucide="arrow-right"></i> <?= e($nextStep['label']) ?></button>
        </form>
        <?php elseif ($needsCashPayment): ?>
        <!-- Laundry sudah selesai tapi belum dibayar (pesanan "Bayar Nanti") -->
        <form method="post" action="mark_paid.php" style="margin:0" onsubmit="return confirm('Tandai pesanan <?= e($o['invoice']) ?> sebagai LUNAS (dibayar cash)?');">
          <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
          <button type="submit" class="btn btn-outline" style="font-size:11px;padding:6px 10px"><i data-lucide="banknote"></i> Tandai Lunas (Cash)</button>
        </form>
        <?php else: ?>
          <span class="done-note"><i data-lucide="check-circle-2"></i> Selesai</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_bottom.php'; ?>
