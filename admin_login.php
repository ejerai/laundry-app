<?php
require_once __DIR__ . '/includes/auth.php';
if (current_admin()) { header('Location: admin/index.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $stmt  = db()->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $a = $stmt->fetch();
    if ($a && password_verify($pass, $a['password'])) {
        $_SESSION['admin_id'] = (int)$a['id'];
        $_SESSION['flash'] = ['title' => 'Login admin berhasil', 'desc' => 'Selamat bekerja!'];
        header('Location: admin/index.php');
        exit;
    }
    $err = 'Email atau password admin salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Admin — Alle Laundry Palapa</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth">
  <div class="auth__art" style="background-image:var(--gradient-hero)">
    <a href="index.php" class="brand">
      <div class="brand-logo" style="background:rgba(255,255,255,.15)"><i data-lucide="shield-check"></i></div>
      <span class="brand-name font-display" style="color:#fff">Alle Laundry Palapa</span>
    </a>
    <div>
      <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(255,255,255,.15);border-radius:999px;padding:6px 14px;font-size:12px;font-weight:500"><i data-lucide="lock" style="width:14px;height:14px"></i> Area Internal</div>
      <h2 class="font-display" style="margin-top:14px">Panel Admin Laundry</h2>
      <p>Kelola transaksi berjalan, konfirmasi tahap pengerjaan, dan pantau aktivitas pelanggan secara real-time.</p>
    </div>
    <div style="font-size:12px;opacity:.7">Akses hanya untuk staff &amp; owner.</div>
  </div>
  <div class="auth__form">
    <div class="inner">
      <div class="badge badge--primary" style="margin-bottom:16px"><i data-lucide="shield-check"></i> Login Admin</div>
      <h1 class="font-display">Masuk ke Panel Admin</h1>
      <p class="sub">Gunakan kredensial admin yang telah diberikan oleh developer.</p>
      <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
      <form method="post">
        <div class="field">
          <label>Email Admin</label>
          <div class="input-wrap"><i data-lucide="mail"></i><input class="input has-icon" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="admin@allelaundry.com" required></div>
        </div>
        <div class="field">
          <label>Kata Sandi</label>
          <div class="input-wrap"><i data-lucide="lock"></i><input class="input has-icon" type="password" name="password" placeholder="••••••••" required></div>
        </div>
        <button type="submit" class="btn btn-hero btn-block btn-lg">Masuk</button>
      </form>
      <div class="demo-box">
        <b>Akun demo:</b><br>
        • admin@allelaundry.com / admin123<br>
        • staff@allelaundry.com / staff123
      </div>
      <p class="auth__foot">Bukan admin? <a href="login.php">Login Member</a></p>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
<script>lucide.createIcons();</script>
</body>
</html>
