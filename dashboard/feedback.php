<?php
$active = 'feedback';
$page_title = 'Feedback & Review';
require_once __DIR__ . '/../includes/cust_top.php';

$uid = (int)$user['id'];

// Submit feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $rating  = (int)($_POST['rating'] ?? 5);
    $comment = trim($_POST['comment'] ?? '');
    if ($rating >= 1 && $rating <= 5 && $comment) {
        db()->prepare("INSERT INTO feedback (user_id,order_id,rating,comment) VALUES (?,?,?,?)")
            ->execute([$uid, $orderId ?: null, $rating, $comment]);
        // Bonus poin
        db()->prepare("UPDATE users SET points = points + 15 WHERE id=?")->execute([$uid]);
        db()->prepare("INSERT INTO point_history (user_id,description,amount) VALUES (?,?,?)")
            ->execute([$uid, 'Berikan Feedback', 15]);
        $_SESSION['flash'] = ['title' => 'Terima kasih atas ulasan Anda!', 'desc' => 'Anda mendapat +15 poin bonus.'];
        header('Location: feedback.php');
        exit;
    }
}

// Pesanan yang bisa di-review
$orders = db()->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
$orders->execute([$uid]);
$orders = $orders->fetchAll();

// Semua ulasan
$reviews = db()->query("SELECT f.*, u.name FROM feedback f JOIN users u ON u.id=f.user_id ORDER BY f.created_at DESC LIMIT 20")->fetchAll();
?>

<div class="page-head">
  <div>
    <h1 class="font-display">Feedback & Review</h1>
    <p>Bagikan pengalaman Anda — kami selalu mendengarkan.</p>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:18px">
  <!-- Form tulis ulasan -->
  <div class="card" style="padding:28px;align-self:start">
    <h3 class="font-display" style="font-size:16px;margin-bottom:14px">Tulis Ulasan</h3>
    <form method="post">
      <div class="field">
        <label>Pilih Transaksi</label>
        <select class="input" name="order_id">
          <option value="">— Tanpa transaksi —</option>
          <?php foreach ($orders as $o): ?>
            <option value="<?= $o['id'] ?>"><?= e($o['invoice']) ?> — <?= e($o['service_label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Rating Anda</label>
        <div id="starPicker" style="display:flex;gap:4px;cursor:pointer">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <span data-star="<?= $i ?>" style="font-size:28px;color:#f59e0b">★</span>
          <?php endfor; ?>
        </div>
        <input type="hidden" name="rating" id="ratingVal" value="5">
      </div>
      <div class="field">
        <label>Ulasan Anda</label>
        <textarea class="input" name="comment" placeholder="Ceritakan pengalaman menggunakan layanan kami…" required></textarea>
      </div>
      <button type="submit" class="btn btn-hero btn-block">Kirim Ulasan</button>
    </form>
  </div>

  <!-- Daftar ulasan -->
  <div class="card" style="padding:28px">
    <h3 class="font-display" style="font-size:16px;margin-bottom:14px">Ulasan Pelanggan</h3>
    <?php if (empty($reviews)): ?>
      <p style="color:var(--muted-foreground)">Belum ada ulasan.</p>
    <?php else: ?>
      <?php foreach ($reviews as $r): ?>
      <div class="review">
        <div class="who">
          <span><?= e($r['name']) ?></span>
          <span style="font-size:12px;color:var(--muted-foreground);font-weight:400"><?= fmt_dt($r['created_at']) ?></span>
        </div>
        <div class="stars" style="margin:4px 0"><?= str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']) ?></div>
        <div style="font-size:14px;color:var(--muted-foreground)"><?= e($r['comment']) ?></div>
        <?php if ($r['admin_reply']): ?>
          <div class="reply"><b>Balasan Admin:</b> <?= e($r['admin_reply']) ?></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<?php
$extra_scripts = <<<'JS'
<script>
document.addEventListener('DOMContentLoaded',function(){
  var picker=document.getElementById('starPicker');
  var val=document.getElementById('ratingVal');
  var stars=picker.querySelectorAll('[data-star]');
  function paint(n){stars.forEach(function(s){s.style.color=parseInt(s.dataset.star)<=n?'#f59e0b':'#d1d5db';});}
  stars.forEach(function(s){
    s.addEventListener('click',function(){val.value=s.dataset.star;paint(parseInt(s.dataset.star));});
    s.addEventListener('mouseenter',function(){paint(parseInt(s.dataset.star));});
  });
  picker.addEventListener('mouseleave',function(){paint(parseInt(val.value));});
});
</script>
JS;
require_once __DIR__ . '/../includes/cust_bottom.php';
?>
