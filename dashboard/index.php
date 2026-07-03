<?php
$active = 'ringkasan';
$page_title = 'Ringkasan';
require_once __DIR__ . '/../includes/cust_top.php';

$uid = (int)$user['id'];
$orderCount = (int)db()->query("SELECT COUNT(*) FROM orders WHERE user_id=$uid")->fetchColumn();
$activeCount = (int)db()->query("SELECT COUNT(*) FROM orders WHERE user_id=$uid AND status!='Selesai'")->fetchColumn();
$voucherCount = (int)db()->query("SELECT COUNT(*) FROM user_vouchers WHERE user_id=$uid AND used=0")->fetchColumn();
$points = (int)$user['points'];
[$tierName, $nextTarget, $nextLabel] = tier_for($points);

// Pesanan terbaru (max 3)
$recent = db()->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 3");
$recent->execute([$uid]);
$recentOrders = $recent->fetchAll();
?>

<div>
  <h1 class="font-display" style="font-size:28px">Selamat Datang, <?= e($user['name']) ?>! 👋</h1>
  <p style="color:var(--muted-foreground)">
    <?= $orderCount > 0 ? 'Berikut ringkasan aktivitas Anda.' : 'Belum ada aktivitas. Yuk mulai dengan membuat pesanan pertamamu.' ?>
  </p>
</div>

<!-- Stats -->
<div class="stats cols-4">
  <div class="card stat">
    <div class="stat__icon tone-primary"><i data-lucide="receipt-text"></i></div>
    <div><div class="stat__label">Total Pesanan</div><div class="stat__value font-display"><?= $orderCount ?></div><div class="stat__hint"><?= $orderCount > 0 ? '' : 'Belum ada pesanan' ?></div></div>
  </div>
  <div class="card stat">
    <div class="stat__icon tone-success"><i data-lucide="gift"></i></div>
    <div><div class="stat__label">Reward Poin</div><div class="stat__value font-display"><?= number_format($points, 0, ',', '.') ?></div><div class="stat__hint"><?= $points > 0 ? '' : 'Mulai kumpulkan poin' ?></div></div>
  </div>
  <div class="card stat">
    <div class="stat__icon tone-warning"><i data-lucide="ticket"></i></div>
    <div><div class="stat__label">Voucher Aktif</div><div class="stat__value font-display"><?= $voucherCount ?></div><div class="stat__hint"><?= $voucherCount > 0 ? '' : 'Belum ada voucher' ?></div></div>
  </div>
  <div class="card stat">
    <div class="stat__icon tone-secondary"><i data-lucide="activity"></i></div>
    <div><div class="stat__label">Cucian Berjalan</div><div class="stat__value font-display"><?= $activeCount ?></div><div class="stat__hint"><?= $activeCount > 0 ? '' : 'Tidak ada proses' ?></div></div>
  </div>
</div>

<!-- Riwayat + Status Member -->
<div style="display:grid;grid-template-columns:1fr 340px;gap:18px">
  <!-- Riwayat -->
  <div class="card">
    <div class="section-head" style="display:flex;justify-content:space-between;align-items:center">
      <div><h2 class="font-display">Riwayat Transaksi</h2><p style="font-size:13px;color:var(--muted-foreground)">Transaksi terbaru Anda</p></div>
      <a href="transactions.php" class="btn btn-ghost" style="font-size:13px">Lihat semua →</a>
    </div>
    <?php if (empty($recentOrders)): ?>
    <div class="empty">
      <div class="empty__icon"><i data-lucide="inbox"></i></div>
      <h3 class="font-display">Belum ada riwayat transaksi</h3>
      <p>Yuk, buat pesanan pertamamu dan nikmati layanan laundry terbaik dari Alle Laundry Palapa.</p>
      <a href="order.php" class="btn btn-hero" style="margin-top:16px"><i data-lucide="package-plus"></i> Buat Pesanan Pertama</a>
    </div>
    <?php else: ?>
    <div class="rows">
      <?php foreach ($recentOrders as $o): ?>
      <div style="padding:16px 22px;display:flex;align-items:center;justify-content:space-between">
        <div style="display:flex;gap:12px;align-items:center">
          <div class="order-icon"><i data-lucide="shirt"></i></div>
          <div>
            <div style="font-weight:600"><?= e($o['invoice']) ?> <span class="st <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span></div>
            <div style="font-size:13px;color:var(--muted-foreground)"><?= e($o['service_label']) ?> • <?= $o['qty'] ?> <?= $o['service_code'] === 'kiloan' ? 'kg' : 'pcs' ?></div>
          </div>
        </div>
        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:800"><?= rupiah($o['total_price']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Status Member -->
  <div class="reward-hero" style="align-self:start">
    <div class="l"><i data-lucide="gift" style="width:16px;height:16px"></i> Status Member</div>
    <div class="v font-display" style="margin-top:8px"><?= e($tierName) ?></div>
    <div style="font-size:13px;opacity:.85;margin-top:8px"><?= number_format($points, 0, ',', '.') ?> / <?= number_format($nextTarget, 0, ',', '.') ?> poin <?= e($nextLabel) ?></div>
    <div class="bar"><div style="width:<?= min(100, round($points / max(1, $nextTarget) * 100)) ?>%"></div></div>
    <p style="font-size:13px;opacity:.9;margin-top:14px">Selesaikan transaksi pertamamu untuk mulai mengumpulkan poin dan naik ke tier Silver!</p>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/cust_bottom.php'; ?>
