<?php
$active = 'vouchers';
$page_title = 'Voucher Saya';
require_once __DIR__ . '/../includes/cust_top.php';

$uid = (int)$user['id'];

// Tukar poin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redeem_voucher_id'])) {
    $vid = (int)$_POST['redeem_voucher_id'];
    $voucher = db()->prepare("SELECT * FROM vouchers WHERE id=? AND active=1");
    $voucher->execute([$vid]);
    $voucher = $voucher->fetch();
    if ($voucher && (int)$user['points'] >= $voucher['point_cost']) {
        $code = 'ALP-' . strtoupper(substr(md5(uniqid()), 0, 6));
        db()->prepare("INSERT INTO user_vouchers (user_id,voucher_id,code,title) VALUES (?,?,?,?)")
            ->execute([$uid, $vid, $code, $voucher['title']]);
        db()->prepare("UPDATE users SET points = points - ? WHERE id=?")->execute([$voucher['point_cost'], $uid]);
        db()->prepare("INSERT INTO point_history (user_id,description,amount) VALUES (?,?,?)")
            ->execute([$uid, 'Tukar voucher: ' . $voucher['title'], -$voucher['point_cost']]);
        $_SESSION['flash'] = ['title' => 'Voucher ditebus!', 'desc' => $voucher['title'] . " • Kode: $code"];
        header('Location: vouchers.php');
        exit;
    }
}

// Refresh user
$stmtU = db()->prepare("SELECT * FROM users WHERE id=?");
$stmtU->execute([$uid]);
$user = $stmtU->fetch() ?: $user;
$points = (int)$user['points'];

$myVouchers = db()->prepare("SELECT * FROM user_vouchers WHERE user_id=? AND used=0 ORDER BY redeemed_at DESC");
$myVouchers->execute([$uid]);
$myVouchers = $myVouchers->fetchAll();

$availableVouchers = db()->query("SELECT * FROM vouchers WHERE active=1 ORDER BY point_cost")->fetchAll();
?>

<div class="page-head">
  <div>
    <h1 class="font-display">Voucher Saya</h1>
    <p>Klaim voucher dengan poin Anda atau gunakan yang aktif.</p>
  </div>
</div>

<!-- Voucher aktif -->
<h3 class="font-display" style="font-size:16px;margin-top:4px">Voucher Aktif (<?= count($myVouchers) ?>)</h3>
<?php if (empty($myVouchers)): ?>
<div class="card">
  <div class="empty">
    <div class="empty__icon"><i data-lucide="ticket"></i></div>
    <h3 class="font-display">Belum ada voucher aktif</h3>
    <p>Kumpulkan poin dari setiap transaksi untuk menukar voucher menarik di bawah ini.</p>
    <a href="#tukar" class="btn btn-hero" style="margin-top:14px">Mulai Kumpulkan Poin</a>
  </div>
</div>
<?php else: ?>
<div class="voucher-grid" style="margin-top:8px">
  <?php foreach ($myVouchers as $v):
    $tag = $v['discount_type'] === 'percent'
        ? 'Diskon ' . $v['discount_value'] . '%' . (!empty($v['max_discount']) ? ' (maks ' . rupiah($v['max_discount']) . ')' : '')
        : 'Potongan ' . rupiah($v['discount_value']);
  ?>
  <div class="voucher">
    <div class="ic"><i data-lucide="ticket"></i></div>
    <h5 class="font-display"><?= e($v['title']) ?></h5>
    <div style="font-size:12px;color:var(--primary);font-weight:600;margin-top:2px"><?= e($tag) ?></div>
    <div style="font-size:12px;color:var(--muted-foreground);margin-top:2px">Kode: <b style="color:var(--foreground)"><?= e($v['code']) ?></b></div>
    <div style="font-size:11px;color:var(--muted-foreground);margin-top:4px">Ditukar <?= fmt_dt($v['redeemed_at']) ?></div>
    <a href="order.php" class="badge badge--success" style="margin-top:10px;width:100%;justify-content:center;text-decoration:none">Gunakan di Pesanan Baru</a>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Tukar Poin -->
<div id="tukar" style="display:flex;justify-content:space-between;align-items:center;margin-top:24px">
  <h3 class="font-display" style="font-size:16px">Tukar Poin</h3>
  <div style="font-size:13px;color:var(--muted-foreground)">Poin Anda: <b style="color:var(--foreground)"><?= number_format($points, 0, ',', '.') ?></b></div>
</div>
<div class="voucher-grid" style="margin-top:8px">
  <?php foreach ($availableVouchers as $v):
    $canRedeem = $points >= $v['point_cost'];
  ?>
  <div class="voucher" style="<?= $canRedeem ? '' : 'opacity:.55' ?>">
    <div class="ic"><i data-lucide="ticket"></i></div>
    <h5 class="font-display"><?= e($v['title']) ?></h5>
    <div class="cost">Tukar dengan <?= number_format($v['point_cost'], 0, ',', '.') ?> poin</div>
    <?php if ($canRedeem): ?>
    <form method="post" style="margin:0">
      <input type="hidden" name="redeem_voucher_id" value="<?= $v['id'] ?>">
      <button type="submit" class="btn btn-hero btn-block" style="font-size:12px;padding:8px">Tukar <?= number_format($v['point_cost'], 0, ',', '.') ?> poin</button>
    </form>
    <?php else: ?>
    <div class="btn btn-outline btn-block" style="font-size:12px;padding:8px;opacity:.5;cursor:default">Tukar <?= number_format($v['point_cost'], 0, ',', '.') ?> poin</div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/cust_bottom.php'; ?>
