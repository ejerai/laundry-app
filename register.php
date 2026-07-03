<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) { header('Location: dashboard/index.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $birth    = $_POST['birthdate'] ?? '';
    $address  = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$name || !$email || !$password) {
        $err = 'Nama, email, dan password wajib diisi.';
    } elseif (strlen($password) < 6) {
        $err = 'Password minimal 6 karakter.';
    } else {
        $chk = db()->prepare("SELECT id FROM users WHERE email=?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $err = 'Email sudah terdaftar. Silakan login.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = db()->prepare("INSERT INTO users (name,email,phone,birthdate,address,password,points) VALUES (?,?,?,?,?,?,100)");
            $ins->execute([$name, $email, $phone, $birth ?: null, $address, $hash]);
            $uid = (int)db()->lastInsertId();
            // Bonus 100 poin
            db()->prepare("INSERT INTO point_history (user_id,description,amount) VALUES (?,?,?)")
                ->execute([$uid, 'Bonus registrasi member baru', 100]);
            $_SESSION['user_id'] = $uid;
            $_SESSION['flash'] = ['title' => 'Registrasi berhasil! 🎉', 'desc' => 'Anda mendapat 100 poin bonus.'];
            header('Location: dashboard/index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Member — Alle Laundry Palapa</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth">
  <div class="auth__form">
    <div class="inner">
      <div style="margin-bottom:20px">
        <a href="index.php" style="display:inline-flex;align-items:center;gap:8px">
          <div class="brand-logo"><i data-lucide="droplets"></i></div>
          <span class="brand-name font-display">Alle Laundry Palapa</span>
        </a>
      </div>
      <h1 class="font-display">Daftar Member</h1>
      <p class="sub">Gratis &amp; dapat 100 poin bonus.</p>
      <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
      <form method="post">
        <div class="field">
          <label>Nama Lengkap</label>
          <div class="input-wrap"><i data-lucide="user"></i><input class="input has-icon" name="name" value="<?= e($_POST['name'] ?? '') ?>" required></div>
        </div>
        <div class="field">
          <label>Email</label>
          <div class="input-wrap"><i data-lucide="mail"></i><input class="input has-icon" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></div>
        </div>
        <div class="field">
          <label>No. WhatsApp</label>
          <div class="input-wrap"><i data-lucide="phone"></i><input class="input has-icon" name="phone" value="<?= e($_POST['phone'] ?? '') ?>" placeholder="08xx xxxx xxxx"></div>
        </div>
        <div class="field">
          <label>Tanggal Lahir</label>
          <div class="input-wrap"><i data-lucide="calendar"></i><input class="input has-icon" type="date" name="birthdate" value="<?= e($_POST['birthdate'] ?? '') ?>"></div>
        </div>
        <div class="field">
          <label>Alamat Lengkap</label>
          <div class="input-wrap"><i data-lucide="map-pin"></i><input class="input has-icon" name="address" value="<?= e($_POST['address'] ?? '') ?>" placeholder="Jl. Contoh No. 123, Kota"></div>
        </div>
        <div class="field">
          <label>Password</label>
          <div class="input-wrap"><i data-lucide="lock"></i><input class="input has-icon" type="password" name="password" placeholder="Minimal 6 karakter" required></div>
        </div>
        <button type="submit" class="btn btn-hero btn-block btn-lg">Daftar Sekarang</button>
      </form>
      <p class="auth__foot">Sudah punya akun? <a href="login.php">Login</a></p>
    </div>
  </div>
  <div class="auth__art">
    <a href="index.php" class="brand">
      <div class="brand-logo" style="background:rgba(255,255,255,.15)"><i data-lucide="droplets"></i></div>
      <span class="brand-name font-display" style="color:#fff">Alle Laundry Palapa</span>
    </a>
    <div>
      <h2 class="font-display">Bergabunglah dengan keluarga Alle</h2>
      <p>Dapatkan keuntungan eksklusif sebagai member.</p>
      <ul>
        <li><i data-lucide="check-circle-2"></i> 100 poin bonus saat registrasi</li>
        <li><i data-lucide="check-circle-2"></i> Voucher diskon eksklusif tiap bulan</li>
        <li><i data-lucide="check-circle-2"></i> Antar jemput gratis untuk member</li>
        <li><i data-lucide="check-circle-2"></i> Tracking cucian real-time</li>
      </ul>
    </div>
    <div></div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
<script>lucide.createIcons();</script>
</body>
</html>
