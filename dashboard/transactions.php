<?php
$active = 'transactions';
$page_title = 'Riwayat Transaksi';
require_once __DIR__ . '/../includes/cust_top.php';

$uid = (int)$user['id'];
$orders = db()->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
$orders->execute([$uid]);
$orders = $orders->fetchAll();
?>

<div class="page-head">
  <div>
    <h1 class="font-display">Riwayat Transaksi</h1>
    <p>Pantau progres pengerjaan cucian Anda secara real-time. Status diperbarui oleh admin laundry.</p>
  </div>
  <a href="order.php" class="btn btn-hero"><i data-lucide="package-plus"></i> Buat Pesanan Baru</a>
</div>

<?php if (empty($orders)): ?>
<div class="card">
  <div class="empty">
    <div class="empty__icon"><i data-lucide="inbox"></i></div>
    <h3 class="font-display">Belum ada riwayat transaksi</h3>
    <p>Yuk, buat pesanan pertamamu dan nikmati layanan laundry terbaik dari Alle Laundry Palapa.</p>
    <a href="order.php" class="btn btn-hero" style="margin-top:16px"><i data-lucide="package-plus"></i> Buat Pesanan Pertama</a>
  </div>
</div>
<?php else: ?>
  <?php foreach ($orders as $o):
    $steps = db()->prepare("SELECT * FROM order_steps WHERE order_id=? ORDER BY step_order");
    $steps->execute([$o['id']]);
    $steps = $steps->fetchAll();
    $completedSteps = array_filter($steps, fn($s) => $s['completed']);
    $currentStep = null;
    foreach ($steps as $s) { if (!$s['completed']) { $currentStep = $s; break; } }
  ?>
  <div class="card" style="margin-top:8px">
    <!-- Header -->
    <div style="padding:22px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--border)">
      <div style="display:flex;gap:12px;align-items:center">
        <div class="order-icon"><i data-lucide="shirt"></i></div>
        <div>
          <div style="font-weight:700;font-family:'Plus Jakarta Sans',sans-serif">
            <?= e($o['invoice']) ?>
            <span class="st <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span>
            <?php if (($o['payment_status'] ?? 'pending') === 'paid'): ?>
              <span class="badge badge--success" style="font-size:10px;padding:2px 8px"><i data-lucide="check" style="width:10px;height:10px"></i> Lunas</span>
            <?php elseif (($o['payment_status'] ?? 'pending') === 'pending'): ?>
              <span class="badge badge--warning" style="font-size:10px;padding:2px 8px"><i data-lucide="clock" style="width:10px;height:10px"></i> Belum Bayar</span>
            <?php else: ?>
              <span class="badge" style="background:rgba(220,38,38,.1);color:var(--destructive);border-color:rgba(220,38,38,.2);font-size:10px;padding:2px 8px">Gagal</span>
            <?php endif; ?>
          </div>
          <div style="font-size:13px;color:var(--muted-foreground)"><?= e($o['service_label']) ?> • <?= $o['qty'] ?> <?= $o['service_code'] === 'kiloan' ? 'kg' : 'pcs' ?> • Dibuat <?= fmt_dt($o['created_at']) ?></div>
        </div>
      </div>
      <div style="text-align:right">
        <div style="font-size:12px;color:var(--muted-foreground)">Total</div>
        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:18px;font-weight:800"><?= rupiah($o['total_price']) ?></div>
      </div>
    </div>

    <!-- Detail + Timeline -->
    <div class="track">
      <div class="track-info">
        <div class="info-line">
          <div class="ic"><i data-lucide="<?= $o['delivery'] === 'pickup' ? 'truck' : 'store' ?>"></i></div>
          <div><div class="k">Layanan Pengiriman</div><div class="v"><?= $o['delivery'] === 'pickup' ? 'Antar-Jemput' : 'Datang ke Toko' ?></div></div>
        </div>
        <div class="info-line">
          <div class="ic"><i data-lucide="clock"></i></div>
          <div><div class="k">Estimasi Siap Diambil</div><div class="v"><?= fmt_dt($o['estimated_ready_at']) ?></div></div>
        </div>
        <?php if (($o['payment_status'] ?? 'pending') === 'pending' && $o['status'] === 'Selesai'): ?>
        <div class="alert alert-error" style="margin:0">
          <div style="display:flex;gap:8px;align-items:flex-start"><i data-lucide="alert-circle" style="width:16px;height:16px;flex-shrink:0;margin-top:2px"></i>
          <span>Laundry Anda sudah selesai dan siap diambil! Silakan selesaikan pembayaran di toko saat pengambilan.</span></div>
        </div>
        <?php elseif (($o['payment_status'] ?? 'pending') === 'pending'): ?>
        <div class="alert alert-info" style="margin:0">
          <div style="display:flex;gap:8px;align-items:flex-start"><i data-lucide="info" style="width:16px;height:16px;flex-shrink:0;margin-top:2px"></i>
          <span>Pesanan ini "Bayar Nanti" — laundry Anda tetap diproses. Pembayaran dilakukan langsung di toko saat pengambilan.</span></div>
        </div>
        <?php elseif ($o['status'] !== 'Selesai'): ?>
        <div class="alert alert-info" style="margin:0">
          <div style="display:flex;gap:8px;align-items:flex-start"><i data-lucide="info" style="width:16px;height:16px;flex-shrink:0;margin-top:2px"></i>
          <span>Menunggu konfirmasi proses dari admin laundry. Status akan diperbarui secara real-time.</span></div>
        </div>
        <?php endif; ?>
      </div>
      <div class="timeline">
        <h4>RIWAYAT &amp; ESTIMASI PENGERJAAN</h4>
        <?php foreach ($steps as $s):
          if ($s['completed']) $cls = 'done';
          elseif ($currentStep && $s['id'] === $currentStep['id']) $cls = 'current';
          else $cls = 'todo';
        ?>
        <div class="tl-item <?= $cls ?>">
          <div class="tl-dot">
            <?php if ($s['completed']): ?>
              <i data-lucide="check-circle-2"></i>
            <?php elseif ($cls === 'current'): ?>
              <i data-lucide="circle-dot"></i>
            <?php else: ?>
              <i data-lucide="circle"></i>
            <?php endif; ?>
          </div>
          <div>
            <div class="tl-title"><?= e($s['label']) ?></div>
            <div class="tl-sub">
              <?php if ($s['completed']): ?>
                Selesai • <?= fmt_dt($s['completed_at']) ?>
              <?php else: ?>
                Estimasi • <?= fmt_dt($s['eta']) ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php
require_once __DIR__ . '/../includes/cust_bottom.php'; ?>
