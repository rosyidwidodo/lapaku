<?php
require_once __DIR__ . '/../config.php';
$admin = require_admin();

function admin_header(string $title, string $active): void {
    $pendingWork = (int) q("SELECT COUNT(*) FROM orders WHERE status IN ('paid','processing')")->fetchColumn();
    $links = [
        'index'    => ['Dashboard', 'chart', 'admin/index.php'],
        'products' => ['Produk & stok', 'box', 'admin/products.php'],
        'orders'   => ['Pesanan', 'truck', 'admin/orders.php'],
        'users'    => ['Pengguna', 'users', 'admin/users.php'],
        'promos'   => ['Promosi', 'tag', 'admin/promos.php'],
        'reports'  => ['Laporan penjualan', 'report', 'admin/reports.php'],
    ]; ?>
<!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= csrf_token() ?>">
<title><?= e($title) ?> | Admin <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= base_url('assets/style.css') ?>">
</head><body>
<div class="admin-shell">
  <aside class="sidebar" id="sidebar">
    <a class="logo" href="<?= base_url('admin/index.php') ?>"><span class="logo-mark">L</span><span><?= APP_NAME ?> <small class="muted" style="font-weight:600">Admin</small></span></a>
    <?php foreach ($links as $k => [$label, $ic, $url]): ?>
      <a class="side-link <?= $active === $k ? 'active' : '' ?>" href="<?= base_url($url) ?>"><?= icon($ic) ?><?= $label ?><?php if ($k === 'orders' && $pendingWork): ?><span class="pill"><?= $pendingWork ?></span><?php endif; ?></a>
    <?php endforeach; ?>
    <div class="side-sep"></div>
    <a class="side-link" href="<?= base_url('index.php') ?>"><?= icon('store') ?>Lihat toko</a>
    <a class="side-link" href="<?= base_url('logout.php') ?>"><?= icon('logout') ?>Keluar</a>
  </aside>
  <main class="admin-main">
    <div class="admin-top">
      <div style="display:flex;align-items:center;gap:12px"><button class="burger no-print" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Menu"><?= icon('menu') ?></button><h1><?= e($title) ?></h1></div>
      <span class="small muted"><?= tgl(date('Y-m-d H:i:s')) ?></span>
    </div>
    <?php foreach ($_SESSION['flash'] ?? [] as [$t, $m]): ?><div class="alert alert-<?= e($t) ?>" data-autoclose><?= e($m) ?></div><?php endforeach; unset($_SESSION['flash']); ?>
<?php }

function admin_footer(string $extra = ''): void { ?>
  </main>
</div>
<script src="<?= base_url('assets/app.js') ?>"></script>
<script>
document.querySelectorAll('[data-open]').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.open).classList.add('open')));
document.querySelectorAll('.modal').forEach(m => m.addEventListener('click', e => { if (e.target === m || e.target.closest('[data-close]')) m.classList.remove('open'); }));
</script>
<?= $extra ?>
</body></html>
<?php }
