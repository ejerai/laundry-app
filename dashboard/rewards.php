<?php
$active = 'rewards';
$page_title = 'Reward Point';
require_once __DIR__ . '/../includes/cust_top.php';

$uid = (int)$user['id'];
$points = (int)$user['points'];
[$tierName, $nextTarget, $nextLabel] = tier_for($points);
$pct = min(100, round($points / max(1, $nextTarget) * 100));

$history = db()->prepare("SELECT * FROM point_history WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
$history->execute([$uid]);
$history = $history->fetchAll();
?>

<div class="page-head">
  <div>
    <h1 class="font-display">Reward Point</h1>
    <p>Kumpulkan poin &amp; tingkatkan membership Anda.</p>
  </div>
</div>

<!-- Hero reward -->
<div class="reward-hero">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px">
    <div>
      <div class="l"><i data-lucide="gift" style="width:16px;height:16px"></i> TOTAL POIN ANDA</div>
      <div class="v font-display" style="margin-top:6px"><?= number_format($points, 0, ',', '.') ?></div>
      <div style="font-size:13px;opacity:.85;margin-top:4px">Setara <?= number_format($points * 10, 0, ',', '.') ?> poin loyalitas</div>
    </div>
    <div style="text-align:right">
      <div style="font-size:13px;opacity:.85">Tier saat ini</div>
      <div style="font-size:13px;font-weight:700">Tier: <?= e($tierName) ?></div>
      <div style="font-size:12px;opacity:.8">Platinum: <?= $tierName === 'Platinum' ? '✓' : number_format(5000 - $points, 0, ',', '.') . ' lagi' ?></div>
    </div>
  </div>
  <div class="bar"><div style="width:<?= $pct ?>%"></div></div>
  <div style="display:flex;justify-content:space-between;font-size:11px;opacity:.8">
    <span>Silver (500)</span><span>Gold (1.000)</span><span>Platinum (5.000)</span>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:4px">
  <!-- Riwayat Poin -->
  <div class="card">
    <div class="section-head"><h2 class="font-display">Riwayat Poin</h2></div>
    <?php if (empty($history)): ?>
      <div class="empty" style="padding:30px"><p>Belum ada riwayat poin.</p></div>
    <?php else: ?>
      <table class="tbl">
        <thead><tr><th>Keterangan</th><th>Poin</th><th>Tanggal</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
          <tr>
            <td><?= e($h['description']) ?></td>
            <td style="font-weight:700;color:<?= $h['amount'] > 0 ? 'var(--success)' : 'var(--destructive)' ?>"><?= $h['amount'] > 0 ? '+' : '' ?><?= number_format($h['amount'], 0, ',', '.') ?></td>
            <td style="font-size:12px;color:var(--muted-foreground)"><?= fmt_dt($h['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
  <!-- Cara kumpul poin -->
  <div class="card" style="padding:28px;align-self:start">
    <h2 class="font-display" style="font-size:16px;margin-bottom:14px">Cara Kumpul Poin</h2>
    <div style="display:flex;flex-direction:column;gap:12px">
      <?php
      $ways = [
        ['shirt', 'Transaksi Laundry', '+1 poin per Rp1.000'],
        ['star', 'Berikan Feedback', '+15 poin per ulasan'],
        ['users', 'Referral Teman', '+100 poin per teman baru'],
      ];
      foreach ($ways as [$ic, $t, $d]):
      ?>
      <div style="display:flex;gap:12px;align-items:center">
        <div style="width:38px;height:38px;border-radius:10px;background:rgba(31,143,230,.1);color:var(--primary);display:grid;place-items:center;flex-shrink:0"><i data-lucide="<?= $ic ?>"></i></div>
        <div><div style="font-weight:600"><?= $t ?></div><div style="font-size:12px;color:var(--muted-foreground)"><?= $d ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/cust_bottom.php'; ?>
