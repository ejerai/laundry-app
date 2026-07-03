<?php
$active = 'profile';
$page_title = 'Profil Saya';
require_once __DIR__ . '/../includes/cust_top.php';

$uid = (int)$user['id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $birth   = $_POST['birthdate'] ?? '';
    $address = trim($_POST['address'] ?? '');
    if ($name) {
        db()->prepare("UPDATE users SET name=?, phone=?, birthdate=?, address=? WHERE id=?")
            ->execute([$name, $phone, $birth ?: null, $address, $uid]);
        $_SESSION['flash'] = ['title' => 'Profil diperbarui', 'desc' => 'Perubahan berhasil disimpan.'];
        header('Location: profile.php');
        exit;
    }
    $msg = 'Nama wajib diisi.';
}

// refresh
$stmtU = db()->prepare("SELECT * FROM users WHERE id=?");
$stmtU->execute([$uid]);
$user = $stmtU->fetch() ?: $user;
[$tierName] = tier_for((int)$user['points']);
?>

<h1 class="font-display" style="font-size:24px">Profil Saya</h1>
<p style="color:var(--muted-foreground);margin-top:2px">Kelola informasi akun dan preferensi Anda.</p>

<div style="display:grid;grid-template-columns:280px 1fr;gap:24px;margin-top:8px">
  <!-- Kartu profil -->
  <div class="card" style="padding:28px;text-align:center;align-self:start">
    <div class="avatar" style="width:80px;height:80px;font-size:28px;margin:0 auto 14px"><?= e(initials($user['name'])) ?></div>
    <div style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;font-size:18px"><?= e($user['name']) ?></div>
    <span class="badge badge--primary" style="margin-top:8px"><?= e($tierName) ?></span>
    <div style="margin-top:16px;text-align:left;font-size:13px;color:var(--muted-foreground);display:flex;flex-direction:column;gap:6px">
      <div><i data-lucide="mail" style="width:14px;height:14px;display:inline;vertical-align:-2px"></i> <?= e($user['email']) ?></div>
      <?php if ($user['phone']): ?><div><i data-lucide="phone" style="width:14px;height:14px;display:inline;vertical-align:-2px"></i> <?= e($user['phone']) ?></div><?php endif; ?>
      <?php if ($user['address']): ?><div><i data-lucide="map-pin" style="width:14px;height:14px;display:inline;vertical-align:-2px"></i> <?= e($user['address']) ?></div><?php endif; ?>
      <?php if ($user['birthdate']): ?><div><i data-lucide="calendar" style="width:14px;height:14px;display:inline;vertical-align:-2px"></i> <?= date('d F Y', strtotime($user['birthdate'])) ?></div><?php endif; ?>
    </div>
  </div>

  <!-- Form edit -->
  <div class="card" style="padding:28px">
    <h2 class="font-display" style="font-size:18px;margin-bottom:4px">Informasi Akun</h2>
    <?php if ($msg): ?><div class="alert alert-error"><?= e($msg) ?></div><?php endif; ?>
    <form method="post" style="margin-top:14px">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
        <div class="field"><label>Nama Lengkap</label><input class="input" name="name" value="<?= e($user['name']) ?>" required></div>
        <div class="field"><label>Email</label><input class="input" value="<?= e($user['email']) ?>" disabled style="opacity:.6"></div>
        <div class="field"><label>No. WhatsApp</label><input class="input" name="phone" value="<?= e($user['phone']) ?>"></div>
        <div class="field"><label>Tanggal Lahir</label><input class="input" type="date" name="birthdate" value="<?= e($user['birthdate']) ?>"></div>
      </div>
      <div class="field"><label>Alamat Lengkap</label><input class="input" name="address" value="<?= e($user['address']) ?>"></div>
      <div style="display:flex;gap:12px;margin-top:8px">
        <button type="submit" class="btn btn-hero">Simpan Perubahan</button>
        <a href="profile.php" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/cust_bottom.php'; ?>
