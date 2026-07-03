<?php
$active = 'dashboard';
$page_title = 'Dashboard Admin';
require_once __DIR__ . '/../includes/admin_top.php';

$allOrders = db()->query("SELECT o.*, u.name AS cust_name FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC")->fetchAll();
$activeOrders = array_filter($allOrders, fn($o) => $o['status'] !== 'Selesai');
$doneOrders   = array_filter($allOrders, fn($o) => $o['status'] === 'Selesai');
$totalRevenue = array_sum(array_column($allOrders, 'total_price'));
$todayOrders  = array_filter($allOrders, fn($o) => date('Y-m-d', strtotime($o['created_at'])) === date('Y-m-d'));
$todayRevenue = array_sum(array_column($todayOrders, 'total_price'));

// Data grafik (30 hari)
$chartData = [];
for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $dayOrders = array_filter($allOrders, fn($o) => date('Y-m-d', strtotime($o['created_at'])) === $d);
    $chartData[] = ['label' => date('d M', strtotime($d)), 'revenue' => array_sum(array_column($dayOrders, 'total_price')), 'count' => count($dayOrders)];
}

$stats = [
    ['Total Pendapatan', rupiah($totalRevenue), 'wallet', 'tone-success'],
    ['Transaksi Masuk', count($allOrders), 'receipt', 'tone-primary'],
    ['Sedang Diproses', count($activeOrders), 'activity', 'tone-warning'],
    ['Selesai', count($doneOrders), 'package-check', 'tone-secondary'],
    ['Pendapatan Hari Ini', rupiah($todayRevenue), 'trending-up', 'tone-success'],
    ['Pesanan Hari Ini', count($todayOrders), 'calendar-clock', 'tone-primary'],
];
?>

<div class="page-head">
  <div>
    <h1 class="font-display">Dashboard Admin</h1>
    <p>Kelola transaksi berjalan dan konfirmasi setiap tahap pengerjaan pesanan kepada pelanggan.</p>
  </div>
  <?php if (count($activeOrders)): ?>
    <span class="badge badge--warning"><i data-lucide="bell"></i> <?= count($activeOrders) ?> pesanan menunggu konfirmasi</span>
  <?php endif; ?>
</div>

<!-- Stats -->
<div class="stats cols-6">
  <?php foreach ($stats as [$label, $value, $icon, $tone]): ?>
  <div class="card stat">
    <div class="stat__icon <?= $tone ?>"><i data-lucide="<?= $icon ?>"></i></div>
    <div style="min-width:0"><div class="stat__label"><?= $label ?></div><div class="stat__value font-display"><?= $value ?></div></div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Charts -->
<div class="charts">
  <div class="card chart-card">
    <div class="chart-card__head">
      <div><div class="chart-card__title font-display">Data Pemasukan</div><div class="chart-card__sub">Total pendapatan per hari</div></div>
    </div>
    <div class="chart-canvas-wrap"><canvas id="revenueChart"></canvas></div>
  </div>
  <div class="card chart-card">
    <div class="chart-card__head">
      <div><div class="chart-card__title font-display">Data Transaksi Masuk</div><div class="chart-card__sub">Jumlah pesanan per hari</div></div>
    </div>
    <div class="chart-canvas-wrap"><canvas id="countChart"></canvas></div>
  </div>
</div>

<!-- Transaksi Berjalan -->
<div class="card">
  <div class="section-head">
    <div class="section-head__row">
      <div>
        <h2 class="font-display">Transaksi Berjalan</h2>
        <p>Klik <strong>Konfirmasi tahap</strong> untuk memajukan status &amp; memberi tahu pelanggan.</p>
      </div>
      <span class="badge badge--primary"><?= count($activeOrders) ?> aktif</span>
    </div>
  </div>
  <?php if (empty($activeOrders)): ?>
    <div class="empty">
      <div class="empty__icon"><i data-lucide="inbox"></i></div>
      <h3 class="font-display">Tidak ada transaksi berjalan</h3>
      <p>Semua pesanan sudah selesai. Pesanan baru dari pelanggan akan muncul di sini.</p>
    </div>
  <?php else: ?>
    <div class="rows">
      <?php foreach ($activeOrders as $o):
        $steps = db()->prepare("SELECT * FROM order_steps WHERE order_id=? ORDER BY step_order");
        $steps->execute([$o['id']]);
        $steps = $steps->fetchAll();
        $completedCount = count(array_filter($steps, fn($s) => $s['completed']));
        $progress = round($completedCount / max(1, count($steps)) * 100);
        $nextStep = null;
        foreach ($steps as $s) { if (!$s['completed']) { $nextStep = $s; break; } }
      ?>
      <div class="order-row">
        <div class="order-id-block">
          <div class="order-icon"><i data-lucide="shirt"></i></div>
          <div style="min-width:0">
            <div class="order-id-top">
              <span class="order-id"><?= e($o['invoice']) ?></span>
              <span class="st <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span>
              <?php if (($o['payment_status'] ?? 'pending') === 'paid'): ?>
                <span class="badge badge--success" style="font-size:10px;padding:2px 8px">✓ Lunas</span>
              <?php elseif (($o['payment_status'] ?? 'pending') === 'pending'): ?>
                <span class="badge badge--warning" style="font-size:10px;padding:2px 8px">Belum Bayar</span>
              <?php else: ?>
                <span class="badge" style="background:rgba(220,38,38,.1);color:var(--destructive);border-color:rgba(220,38,38,.2);font-size:10px;padding:2px 8px">Gagal</span>
              <?php endif; ?>
            </div>
            <div class="order-sub"><?= e($o['service_label']) ?> • <?= $o['qty'] ?> <?= $o['service_code'] === 'kiloan' ? 'kg' : 'pcs' ?></div>
            <div class="order-meta"><i data-lucide="clock"></i> Dibuat <?= fmt_dt($o['created_at']) ?></div>
            <div class="order-meta"><i data-lucide="user"></i> <?= e($o['cust_name']) ?></div>
          </div>
        </div>
        <div class="delivery">
          <div class="delivery-line"><i data-lucide="<?= $o['delivery'] === 'pickup' ? 'truck' : 'store' ?>"></i><span><?= $o['delivery'] === 'pickup' ? 'Antar-Jemput' : 'Datang ke Toko' ?></span></div>
          <?php if ($o['address']): ?><div class="address"><i data-lucide="map-pin"></i><span><?= e($o['address']) ?></span></div><?php endif; ?>
          <div class="eta">Estimasi selesai: <b><?= fmt_dt($o['estimated_ready_at']) ?></b></div>
        </div>
        <div class="order-right">
          <div class="total-line"><span>Total</span><b class="font-display"><?= rupiah($o['total_price']) ?></b></div>
          <div class="progress-box">
            <div class="progress-top"><span>Progres</span><b><?= $progress ?>%</b></div>
            <div class="progress-track"><div class="progress-fill" style="width:<?= $progress ?>%"></div></div>
            <div class="steps">
              <?php foreach ($steps as $s): ?>
                <div class="step <?= $s['completed'] ? 'done' : 'todo' ?>">
                  <i data-lucide="<?= $s['completed'] ? 'check-circle-2' : 'circle' ?>"></i><span><?= e($s['status_key']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php if ($nextStep): ?>
            <?php if (($o['payment_status'] ?? 'pending') === 'paid'): ?>
            <form method="post" action="advance.php" style="margin:0">
              <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
              <button type="submit" class="btn btn-hero btn-block" style="font-size:13px">
                <i data-lucide="send"></i> Konfirmasi tahap: <?= e($nextStep['label']) ?> <i data-lucide="arrow-right"></i>
              </button>
            </form>
            <?php else: ?>
            <div class="alert alert-info" style="margin:0;font-size:12px">
              <div style="display:flex;gap:6px;align-items:center"><i data-lucide="clock" style="width:14px;height:14px;flex-shrink:0"></i>
              Menunggu pembayaran dari pelanggan. Proses hanya bisa dimulai setelah pembayaran lunas.</div>
            </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Riwayat Selesai -->
<?php if (!empty($doneOrders)): ?>
<div class="card">
  <div class="section-head">
    <h2 class="font-display">Riwayat Pesanan Selesai</h2>
    <p><?= count($doneOrders) ?> pesanan telah diserahkan ke pelanggan.</p>
  </div>
  <div class="rows">
    <?php foreach ($doneOrders as $o): ?>
    <div style="padding:16px 22px;display:flex;align-items:center;justify-content:space-between">
      <div style="display:flex;gap:12px;align-items:center">
        <div class="order-icon"><i data-lucide="shirt"></i></div>
        <div>
          <div style="font-weight:600"><?= e($o['invoice']) ?> <span class="st st-Selesai">Selesai</span></div>
          <div style="font-size:13px;color:var(--muted-foreground)"><?= e($o['cust_name']) ?> • <?= e($o['service_label']) ?> • <?= fmt_dt($o['created_at']) ?></div>
        </div>
      </div>
      <div style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:800"><?= rupiah($o['total_price']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php
$chartJson = json_encode($chartData);
$extra_scripts = <<<JS
<script>
var data = $chartJson;
var labels = data.map(d=>d.label);
var revenue = data.map(d=>d.revenue);
var counts = data.map(d=>d.count);
var gridC = 'rgba(15,23,41,.06)';
new Chart(document.getElementById('revenueChart'),{type:'line',data:{labels,datasets:[{data:revenue,borderColor:'#1f8fe6',borderWidth:2.5,tension:.35,fill:true,pointRadius:0,backgroundColor:function(ctx){var c=ctx.chart,a=c.chartArea;if(!a)return'rgba(31,143,230,.12)';var g=c.ctx.createLinearGradient(0,a.top,0,a.bottom);g.addColorStop(0,'rgba(31,143,230,.28)');g.addColorStop(1,'rgba(31,143,230,0)');return g;}}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{grid:{display:false},ticks:{font:{size:10},maxTicksLimit:10}},y:{grid:{color:gridC},ticks:{font:{size:10},callback:function(v){return v>=1000?v/1000+'k':v}}}}}});
new Chart(document.getElementById('countChart'),{type:'bar',data:{labels,datasets:[{data:counts,backgroundColor:'#7cc4f2',borderRadius:6,maxBarThickness:28}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{grid:{display:false},ticks:{font:{size:10},maxTicksLimit:10}},y:{grid:{color:gridC},ticks:{font:{size:10},precision:0,stepSize:1},beginAtZero:true}}}});
</script>
JS;
require_once __DIR__ . '/../includes/admin_bottom.php';
?>
