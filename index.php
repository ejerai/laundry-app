<?php
require_once __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Alle Laundry Palapa — Laundry Cepat, Bersih, dan Terpercaya</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="background:#fff">

<!-- Navbar -->
<div class="lp-nav" style="background:#fff;border-bottom:1px solid var(--border);position:sticky;top:0;z-index:40">
  <a href="index.php" class="brand">
    <div class="brand-logo"><i data-lucide="droplets"></i></div>
    <div><div class="brand-name font-display">Alle Laundry</div></div>
  </a>
  <nav>
    <a href="#tentang">Tentang</a>
    <a href="#layanan">Layanan</a>
    <a href="#keunggulan">Keunggulan</a>
  </nav>
  <div class="lp-actions">
    <a href="login.php" class="btn btn-ghost">Login</a>
    <a href="register.php" class="btn btn-hero">Daftar</a>
  </div>
</div>

<!-- Hero -->
<section class="hero">
  <div>
    <div class="pill">🏆 Pilihan loyalti pelanggan setia sejak 2011</div>
    <h1 class="font-display"><span class="accent">Alle Laundry</span> Palapa</h1>
    <p class="lead">Laundry Cepat, Bersih, dan Mengutamakan Kepuasan Pelanggan.</p>
    <div class="cta">
      <a href="register.php" class="btn btn-hero btn-lg">Daftar Sekarang</a>
      <a href="login.php" class="btn btn-outline btn-lg">Login</a>
    </div>
    <div class="stats">
      <div><div class="n">12K+</div><div class="l">Pelanggan</div></div>
      <div><div class="n">13</div><div class="l">Tahun</div></div>
      <div><div class="n">4.9★</div><div class="l">Rating</div></div>
    </div>
  </div>

  <div class="hero-card">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px">
      <h4 class="font-display">Nota #ALP-2841</h4>
      <span class="badge badge--success">Sedang Diproses</span>
    </div>
    <div class="row"><div class="dot"><i data-lucide="check"></i></div> Diterima <span style="margin-left:auto;font-size:12px;color:var(--muted-foreground)">Sen, 09:34</span></div>
    <div class="row"><div class="dot"><i data-lucide="check"></i></div> Pencucian <span style="margin-left:auto;font-size:12px;color:var(--muted-foreground)">Sen, 10:15</span></div>
    <div class="row" style="color:var(--primary);font-weight:600">
      <div class="dot" style="background:rgba(31,143,230,.12);color:var(--primary)"><i data-lucide="circle-dot"></i></div> Pengeringan
    </div>
    <div class="row" style="color:var(--muted-foreground)">
      <div class="dot" style="background:var(--muted);color:var(--muted-foreground)"><i data-lucide="circle"></i></div> Siap Diambil
    </div>
    <div class="summary">
      <div><div class="lbl">Poin Aktif</div><div class="big">1,240</div></div>
      <div style="background-image:var(--gradient-brand);color:#fff;border-radius:12px"><div class="lbl" style="opacity:.85">Voucher</div><div class="big" style="color:#fff">3 Aktif</div></div>
    </div>
  </div>
</section>

<!-- Tentang -->
<section class="section" id="tentang" style="background:var(--bg);border-radius:0">
  <div style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--primary);font-weight:700;text-align:center">TENTANG KAMI</div>
  <h2 class="section-title" style="margin-top:6px">Merawat pakaian Anda sejak 2011</h2>
  <p class="section-sub" style="max-width:600px;margin-left:auto;margin-right:auto">
    Dengan pengalaman lebih dari 13 tahun, Alle Laundry Palapa menjadi mitra terpercaya ribuan keluarga untuk kebersihan dan perawatan pakaian.
  </p>
</section>

<!-- Layanan -->
<section class="section" id="layanan">
  <div style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--primary);font-weight:700;text-align:center">LAYANAN KAMI</div>
  <h2 class="section-title" style="margin-top:6px">Solusi laundry lengkap untuk setiap kebutuhan</h2>
  <p class="section-sub">Pilih layanan sesuai kebutuhan Anda</p>
  <div class="svc-grid">
    <div class="svc">
      <div class="ic"><i data-lucide="shirt"></i></div>
      <h5 class="font-display">Laundry Kiloan</h5>
      <p>Cuci, kering, lipat dengan harga ekonomis per kilogram.</p>
      <div class="price">Mulai Rp 7.000 / kg</div>
    </div>
    <div class="svc">
      <div class="ic"><i data-lucide="layers"></i></div>
      <h5 class="font-display">Laundry Satuan</h5>
      <p>Perawatan khusus pakaian per item; kemeja, jas, gaun.</p>
      <div class="price">Mulai Rp 6.000</div>
    </div>
    <div class="svc">
      <div class="ic"><i data-lucide="sparkles"></i></div>
      <h5 class="font-display">Dry Cleaning</h5>
      <p>Pembersihan tanpa air untuk bahan halus dan bermotif.</p>
      <div class="price">Mulai Rp 35.000</div>
    </div>
    <div class="svc">
      <div class="ic"><i data-lucide="truck"></i></div>
      <h5 class="font-display">Antar Jemput</h5>
      <p>Gratis jemput & antar untuk semua member.</p>
      <div class="price" style="color:var(--success)">GRATIS</div>
    </div>
  </div>
</section>

<!-- Keunggulan -->
<section class="section" id="keunggulan" style="background:var(--bg)">
  <div style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;color:var(--primary);font-weight:700;text-align:center">KEUNGGULAN</div>
  <h2 class="section-title" style="margin-top:6px">Lebih dari sekadar laundry biasa</h2>
  <p class="section-sub">Setiap transaksi memberi Anda keuntungan lebih melalui program loyalti pelanggan.</p>
  <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px">
    <?php
    $benefits = [
      ['check-circle-2', '100 poin bonus saat registrasi'],
      ['ticket', 'Voucher diskon eksklusif tiap bulan'],
      ['truck', 'Antar jemput gratis untuk member'],
      ['activity', 'Tracking cucian real-time'],
    ];
    foreach ($benefits as [$ic, $txt]):
    ?>
    <div class="card" style="padding:22px;text-align:center">
      <div style="width:44px;height:44px;border-radius:12px;background:rgba(31,143,230,.1);color:var(--primary);display:grid;place-items:center;margin:0 auto 12px"><i data-lucide="<?= $ic ?>"></i></div>
      <div style="font-size:14px;font-weight:600"><?= $txt ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<footer class="lp-footer">&copy; <?= date('Y') ?> Alle Laundry Palapa. All rights reserved.</footer>

<script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
<script>lucide.createIcons();</script>
</body>
</html>
