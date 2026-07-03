<?php
/** Layout atas dashboard pelanggan. Set $active dan $page_title sebelum include. */
require_once __DIR__ . '/auth.php';
$user = require_user();
$active = $active ?? '';
$page_title = $page_title ?? 'Dashboard';
[$tierName] = tier_for((int)$user['points']);

$nav = [
    'ringkasan'    => ['index.php', 'Ringkasan', 'layout-dashboard'],
    'profile'      => ['profile.php', 'Profil', 'user'],
    'transactions' => ['transactions.php', 'Riwayat Transaksi', 'receipt-text'],
    'rewards'      => ['rewards.php', 'Reward Point', 'gift'],
    'vouchers'     => ['vouchers.php', 'Voucher Saya', 'ticket'],
    'feedback'     => ['feedback.php', 'Feedback', 'message-square-heart'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title) ?> — Alle Laundry Palapa</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="sidebar__brand">
      <div class="brand-logo"><i data-lucide="droplets"></i></div>
      <div><div class="brand-name font-display">Alle Laundry</div><div class="brand-sub">Palapa</div></div>
    </div>
    <div class="sidebar__cta">
      <a class="btn btn-hero btn-block" href="<?= base_url('dashboard/order.php') ?>"><i data-lucide="package-plus"></i> Buat Pesanan</a>
    </div>
    <nav class="sidebar__nav">
      <?php foreach ($nav as $key => [$href, $label, $icon]): ?>
        <a class="nav-item <?= $active === $key ? 'is-active' : '' ?>" href="<?= base_url('dashboard/' . $href) ?>">
          <i data-lucide="<?= $icon ?>"></i><span><?= $label ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar__footer">
      <div class="points-card">
        <div class="l">Poin Anda</div>
        <div class="v"><?= number_format((int)$user['points'], 0, ',', '.') ?></div>
        <div class="t"><?= e($tierName) ?></div>
      </div>
      <a class="nav-item" href="<?= base_url('logout.php') ?>"><i data-lucide="log-out"></i><span>Logout</span></a>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <div>
        <div class="greet">Selamat datang,</div>
        <div class="who font-display"><?= e($user['name']) ?></div>
      </div>
      <div class="spacer"></div>
      <button class="icon-btn"><i data-lucide="bell"></i></button>
      <div class="avatar"><?= e(initials($user['name'])) ?></div>
    </header>
    <main class="content">
      <div class="container">
