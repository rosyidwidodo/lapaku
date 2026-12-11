<?php
require __DIR__ . '/config.php';
$u = require_login();
expire_pending_orders();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'received') {
    $id = (int) $_POST['order_id'];
    $o = q("SELECT * FROM orders WHERE id = ? AND user_id = ? AND status = 'shipped'", [$id, $u['id']])->fetch();
    if ($o) {
        q("UPDATE orders SET status = 'delivered', paid_at = COALESCE(paid_at, NOW()) WHERE id = ?", [$id]);
        add_tracking($id, 'delivered', 'Pesanan diterima oleh pembeli');
        flash('success', 'Pesanan selesai. Yuk beri ulasan untuk produknya!');
    }
    redirect('orders.php?tab=delivered');
}

$tabs = ['all' => 'Semua', 'pending' => 'Belum Bayar', 'packing' => 'Dikemas', 'shipped' => 'Dikirim', 'delivered' => 'Selesai', 'cancelled' => 'Dibatalkan'];
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'all';
$filter = match ($tab) {
    'all' => '', 'packing' => " AND status IN ('paid','processing')", default => " AND status = " . db()->quote($tab),
};
$orders = q("SELECT * FROM orders WHERE user_id = ? $filter ORDER BY created_at DESC", [$u['id']])->fetchAll();
$itemsBy = [];
if ($orders) {
    $ids = implode(',', array_map('intval', array_column($orders, 'id')));
    foreach (q("SELECT * FROM order_items WHERE order_id IN ($ids)") as $it) $itemsBy[$it['order_id']][] = $it;
}
$pageTitle = 'Pesanan saya';
require __DIR__ . '/partials/header.php';
?>
<h1>Pesanan saya</h1>
<nav class="tabs"><?php foreach ($tabs as $k => $v): ?><a class="<?= $tab === $k ? 'active' : '' ?>" href="?tab=<?= $k ?>"><?= $v ?></a><?php endforeach; ?></nav>

<?php if (!$orders): ?>
  <div class="card empty"><div class="big">📦</div><p>Belum ada pesanan di sini.</p><a class="btn btn-primary" href="<?= base_url('index.php') ?>">Belanja sekarang</a></div>
<?php endif; ?>

<?php foreach ($orders as $o): $its = $itemsBy[$o['id']] ?? []; $first = $its[0] ?? null; ?>
  <article class="card order-card">
    <div class="order-head"><span><b><?= e($o['invoice']) ?></b> <span class="muted">· <?= tgl($o['created_at']) ?></span></span><?= status_badge($o['status']) ?></div>
    <?php if ($first): ?>
      <div class="line-item"><img src="<?= e(product_img($first['product_image'])) ?>" alt="">
        <div><div style="font-weight:600"><?= e($first['product_name']) ?></div><div class="small muted"><?= (int) $first['qty'] ?> × <?= rupiah($first['price']) ?></div>
          <?php if (count($its) > 1): ?><div class="small muted">+<?= count($its) - 1 ?> produk lainnya</div><?php endif; ?></div><span></span></div>
    <?php endif; ?>
    <div class="order-foot">
      <span>Total belanja <b style="color:var(--price)"><?= rupiah($o['total']) ?></b></span>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn btn-ghost btn-sm" href="<?= base_url('track.php?id=' . $o['id']) ?>"><?= icon('truck', 16) ?>Lacak</a>
        <?php if ($o['status'] === 'pending'): ?><a class="btn btn-primary btn-sm" href="<?= base_url('payment.php?id=' . $o['id']) ?>">Bayar sekarang</a><?php endif; ?>
        <?php if ($o['status'] === 'shipped'): ?>
          <form method="post" data-confirm="Pastikan paket sudah kamu terima. Lanjutkan?"><?= csrf_field() ?><input type="hidden" name="action" value="received"><input type="hidden" name="order_id" value="<?= $o['id'] ?>"><button class="btn btn-primary btn-sm">Pesanan diterima</button></form>
        <?php endif; ?>
        <?php if ($o['status'] === 'delivered' && $first && $first['product_id']): ?><a class="btn btn-soft btn-sm" href="<?= base_url('product.php?id=' . $first['product_id'] . '#ulasan') ?>">Beri ulasan</a><?php endif; ?>
      </div>
    </div>
  </article>
<?php endforeach; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
