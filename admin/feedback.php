<?php
$active = 'feedback';
$page_title = 'Review & Feedback';
require_once __DIR__ . '/../includes/admin_top.php';

// Balas ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['feedback_id'])) {
    $fid   = (int)$_POST['feedback_id'];
    $reply = trim($_POST['reply'] ?? '');
    if ($reply) {
        db()->prepare("UPDATE feedback SET admin_reply=? WHERE id=?")->execute([$reply, $fid]);
        $_SESSION['flash'] = ['title' => 'Balasan terkirim', 'desc' => 'Ulasan berhasil dibalas.'];
        header('Location: feedback.php');
        exit;
    }
}

$reviews = db()->query("SELECT f.*, u.name FROM feedback f JOIN users u ON u.id=f.user_id ORDER BY f.created_at DESC")->fetchAll();
$avg = db()->query("SELECT ROUND(AVG(rating),1) FROM feedback")->fetchColumn();
?>

<div class="page-head">
  <div>
    <h1 class="font-display">Review & Feedback</h1>
    <p><?= count($reviews) ?> ulasan • Rata-rata <?= $avg ?: '-' ?> ★</p>
  </div>
</div>

<div class="card" style="padding:28px">
  <?php if (empty($reviews)): ?>
    <div class="empty"><div class="empty__icon"><i data-lucide="message-square-heart"></i></div><h3 class="font-display">Belum ada ulasan</h3></div>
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
        <div class="reply"><b>Balasan Anda:</b> <?= e($r['admin_reply']) ?></div>
      <?php else: ?>
        <form method="post" style="margin-top:10px;display:flex;gap:8px">
          <input type="hidden" name="feedback_id" value="<?= $r['id'] ?>">
          <input class="input" name="reply" placeholder="Tulis balasan…" required style="flex:1;height:38px">
          <button type="submit" class="btn btn-hero" style="font-size:12px;padding:8px 14px">Balas</button>
        </form>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_bottom.php'; ?>
