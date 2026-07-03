<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) { header('Location: dashboard/index.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $stmt  = db()->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if ($u && password_verify($pass, $u['password'])) {
        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['flash'] = ['title' => 'Login berhasil', 'desc' => 'Selamat datang kembali!'];
        header('Location: dashboard/index.php');
        exit;
    }
    $err = 'Email atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login Member — Alle Laundry Palapa</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth">
  <div class="auth__art">
    <a href="index.php" class="brand">
      <div class="brand-logo" style="background:rgba(255,255,255,.15)"><i data-lucide="droplets"></i></div>
      <span class="brand-name font-display" style="color:#fff">Alle Laundry Palapa</span>
    </a>
    <div>
      <h2 class="font-display">Selamat datang kembali!</h2>
      <p>Lanjutkan perjalanan loyalti Anda. Cek poin, klaim voucher, dan pantau cucian Anda di satu tempat.</p>
    </div>
    <div></div>
  </div>
  <div class="auth__form">
    <div class="inner">
      <h1 class="font-display">Login Member</h1>
      <p class="sub">Masuk untuk mengakses dashboard Anda.</p>
      <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
      <form method="post">
        <div class="field">
          <label>Email</label>
          <div class="input-wrap"><i data-lucide="mail"></i><input class="input has-icon" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="Silakan masukkan email Anda" required></div>
        </div>
        <div class="field">
          <label>Password</label>
          <div class="input-wrap"><i data-lucide="lock"></i><input class="input has-icon" type="password" name="password" placeholder="Silakan masukkan kata sandi Anda" required></div>
        </div>
        <button type="submit" class="btn btn-hero btn-block btn-lg">Login</button>
      </form>
      <p class="auth__foot">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
      <div class="demo-box">
        <b>Akun demo pelanggan:</b><br>
        ezra@gmail.com / ezra123
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
<script>lucide.createIcons();</script>
</body>
</html>
