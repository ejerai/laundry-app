<?php
$active = 'members';
$page_title = 'Daftar Member';
require_once __DIR__ . '/../includes/admin_top.php';

$members = db()->query("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) AS order_count FROM users u ORDER BY u.created_at DESC")->fetchAll();
?>

<div class="page-head">
  <div>
    <h1 class="font-display">Daftar Member</h1>
    <p><?= count($members) ?> member terdaftar.</p>
  </div>
</div>

<div class="card">
  <?php if (empty($members)): ?>
    <div class="empty"><div class="empty__icon"><i data-lucide="users"></i></div><h3 class="font-display">Belum ada member</h3></div>
  <?php else: ?>
  <table class="tbl">
    <thead><tr><th>Nama</th><th>Email</th><th>No. HP</th><th>Poin</th><th>Tier</th><th>Pesanan</th><th>Terdaftar</th></tr></thead>
    <tbody>
    <?php foreach ($members as $m):
      [$tier] = tier_for((int)$m['points']);
    ?>
    <tr>
      <td style="font-weight:600"><?= e($m['name']) ?></td>
      <td><?= e($m['email']) ?></td>
      <td><?= e($m['phone']) ?></td>
      <td style="font-weight:700;color:var(--primary)"><?= number_format((int)$m['points'], 0, ',', '.') ?></td>
      <td><span class="badge badge--primary"><?= e($tier) ?></span></td>
      <td><?= $m['order_count'] ?></td>
      <td style="font-size:12px;color:var(--muted-foreground)"><?= fmt_dt($m['created_at']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_bottom.php'; ?>
