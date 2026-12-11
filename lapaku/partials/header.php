<?php
$u = user();
$cc = $u ? cart_count() : 0;
$qv = $_GET['q'] ?? '';
$current = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf" content="<?= csrf_token() ?>">
<meta name="theme-color" content="#2e9c8b">
<title><?= e(($pageTitle ?? 'Belanja Online') . ' | ' . APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/style.css') ?>">
</head>
<body>
<header class="topbar">
  <div class="container topbar-inner">
    <a class="logo" href="<?= base_url('index.php') ?>"><span class="logo-mark">L</span><span class="logo-text"><?= APP_NAME ?></span></a>
    <form class="search" action="<?= base_url('index.php') ?>" method="get" role="search">
      <input id="searchInput" type="search" name="q" value="<?= e($qv) ?>" placeholder="Cari produk atau kategori" autocomplete="off" aria-label="Cari produk">
      <button type="submit" aria-label="Cari"><?= icon('search', 18) ?></button>
      <div class="suggest" id="suggestBox" data-url="<?= base_url('search_suggest.php') ?>"></div>
    </form>
    <nav class="top-actions">
      <a class="icon-btn" href="<?= base_url('cart.php') ?>" aria-label="Keranjang"><?= icon('cart', 22) ?><span class="count" data-cart-count data-n="<?= $cc ?>"><?= $cc ?></span></a>
      <?php if ($u): ?>
        <div class="dropdown">
          <button type="button"><span class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span><span class="hide-sm"><?= e(explode(' ', $u['name'])[0]) ?></span></button>
          <div class="menu">
            <div class="small muted" style="padding:8px 12px 4px">@<?= e($u['username']) ?></div>
            <a href="<?= base_url('orders.php') ?>"><?= icon('box', 18) ?>Pesanan saya</a>
            <a href="<?= base_url('profile.php') ?>"><?= icon('user', 18) ?>Profil & alamat</a>
            <?php if ($u['role'] === 'admin'): ?><a href="<?= base_url('admin/index.php') ?>"><?= icon('chart', 18) ?>Panel admin</a><?php endif; ?>
            <a href="<?= base_url('logout.php') ?>"><?= icon('logout', 18) ?>Keluar</a>
          </div>
        </div>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm" href="<?= base_url('login.php') ?>">Masuk</a>
        <a class="btn btn-primary btn-sm" href="<?= base_url('register.php') ?>">Daftar</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="<?= $mainClass ?? 'container page' ?>">
<?php foreach ($_SESSION['flash'] ?? [] as [$t, $m]): ?>
  <div class="alert alert-<?= e($t) ?>" data-autoclose><?= e($m) ?></div>
<?php endforeach; unset($_SESSION['flash']); ?>
