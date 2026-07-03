<?php
/** Layout atas dashboard admin. Set $active dan $page_title sebelum include. */
require_once __DIR__ . '/auth.php';
$admin = require_admin();
$active = $active ?? '';
$page_title = $page_title ?? 'Dashboard Admin';

$nav = [
    'dashboard'    => ['index.php', 'Dashboard', 'layout-dashboard'],
    'orders'       => ['orders.php', 'Pesanan', 'package'],
    'members'      => ['members.php', 'Daftar Member', 'users'],
    'feedback'     => ['feedback.php', 'Review & Feedback', 'message-square-heart'],
    'prices'       => ['prices.php', 'Daftar Harga', 'tags'],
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
      <div><div class="brand-name font-display">Alle Laundry</div><div class="brand-sub">Admin Panel</div></div>
    </div>
    <nav class="sidebar__nav" style="padding-top:12px">
      <?php foreach ($nav as $key => [$href, $label, $icon]): ?>
        <a class="nav-item <?= $active === $key ? 'is-active' : '' ?>" href="<?= base_url('admin/' . $href) ?>">
          <i data-lucide="<?= $icon ?>"></i><span><?= $label ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar__footer">
      <a class="nav-item" href="<?= base_url('logout.php?admin=1') ?>"><i data-lucide="log-out"></i><span>Logout</span></a>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <div>
        <div class="greet">Selamat datang,</div>
        <div class="who font-display"><?= e($admin['name']) ?></div>
      </div>
      <div class="spacer"></div>
      <button class="icon-btn"><i data-lucide="bell"></i></button>
      <div class="avatar"><?= e(initials($admin['name'])) ?></div>
    </header>
    <main class="content">
      <div class="container">
