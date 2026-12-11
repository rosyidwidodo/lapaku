<?php
require __DIR__ . '/config.php';
$u = require_login();
$id = (int) ($_GET['id'] ?? 0);
$o = $u['role'] === 'admin'
    ? q('SELECT * FROM orders WHERE id = ?', [$id])->fetch()
    : q('SELECT * FROM orders WHERE id = ? AND user_id = ?', [$id, $u['id']])->fetch();
if (!$o) { flash('error', 'Pesanan tidak ditemukan.'); redirect('orders.php'); }
$items = q('SELECT * FROM order_items WHERE order_id = ?', [$id])->fetchAll();
$logs = q('SELECT * FROM order_tracking WHERE order_id = ? ORDER BY created_at DESC, id DESC', [$id])->fetchAll();

$steps = ['pending' => ['Dibuat', 'clock'], 'paid' => ['Dibayar', 'wallet'], 'processing' => ['Dikemas', 'box'], 'shipped' => ['Dikirim', 'truck'], 'delivered' => ['Selesai', 'check']];
$order = array_keys($steps);
$pos = $o['status'] === 'cancelled' ? -1 : array_search($o['status'], $order, true);
$fill = $pos > 0 ? $pos / (count($order) - 1) * 84 : 0;

$pageTitle = 'Lacak pesanan';
require __DIR__ . '/partials/header.php';
?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px">
  <div><h1 style="margin:0">Lacak pesanan</h1><span class="muted small"><?= e($o['invoice']) ?> · <?= tgl($o['created_at']) ?></span></div>
  <?= status_badge($o['status']) ?>
</div>

<div class="layout-2">
  <div style="display:grid;gap:16px">
    <section class="card">
      <?php if ($o['status'] === 'cancelled'): ?>
        <div class="alert alert-error" style="margin:0">Pesanan ini dibatalkan. Dana akan dikembalikan bila sudah dibayar.</div>
      <?php else: ?>
        <div class="stepper"><div class="fill" style="width:<?= $fill ?>%"></div>
          <?php foreach ($order as $i => $k): ?>
            <div class="step <?= $i <= $pos ? 'done' : '' ?>"><div class="dot"><?= icon($steps[$k][1], 18) ?></div><span class="lbl"><?= $steps[$k][0] ?></span></div>
          <?php endforeach; ?></div>
      <?php endif; ?>
      <div class="grid-2" style="margin-top:18px">
        <div><div class="small muted">Kurir</div><b><?= e(COURIERS[$o['courier']][0] ?? $o['courier']) ?></b></div>
        <div><div class="small muted">No. resi</div><b><?= $o['tracking_number'] ? e($o['tracking_number']) : '<span class="muted">Menunggu dikirim</span>' ?></b></div>
      </div>
    </section>

    <section class="card">
      <h3>Riwayat perjalanan</h3>
      <ul class="timeline"><?php foreach ($logs as $l): ?>
        <li><b><?= e(STATUSES[$l['status']][0] ?? $l['status']) ?></b><div><?= e($l['note']) ?></div><div class="small muted"><?= tgl($l['created_at']) ?></div></li>
      <?php endforeach; ?></ul>
    </section>

    <section class="card">
      <h3>Alamat pengiriman</h3>
      <div class="addr"><?= icon('pin') ?><div><b><?= e($o['recipient_name']) ?></b> · <?= e($o['recipient_phone']) ?><div class="muted"><?= e($o['shipping_address']) ?></div></div></div>
    </section>
  </div>

  <aside class="card sticky">
    <h3>Rincian</h3>
    <?php foreach ($items as $it): ?>
      <div class="line-item" style="grid-template-columns:52px 1fr"><img src="<?= e(product_img($it['product_image'])) ?>" alt="" style="width:52px;height:52px">
        <div class="small"><div style="font-weight:600"><?= e($it['product_name']) ?></div><span class="muted"><?= (int) $it['qty'] ?> × <?= rupiah($it['price']) ?></span></div></div>
    <?php endforeach; ?>
    <div class="sum-row"><span>Subtotal</span><span><?= rupiah($o['subtotal']) ?></span></div>
    <div class="sum-row"><span>Ongkir</span><span><?= rupiah($o['shipping_cost']) ?></span></div>
    <?php if ($o['discount']): ?><div class="sum-row" style="color:var(--green)"><span>Diskon <?= e($o['promo_code']) ?></span><span>−<?= rupiah($o['discount']) ?></span></div><?php endif; ?>
    <div class="sum-row sum-total"><span>Total</span><span><?= rupiah($o['total']) ?></span></div>
    <div class="sum-row small"><span class="muted">Pembayaran</span><span><?= e(PAYMENTS[$o['payment_method']] ?? $o['payment_method']) ?></span></div>
    <?php if ($o['status'] === 'pending'): ?><a class="btn btn-primary btn-block" href="<?= base_url('payment.php?id=' . $id) ?>" style="margin-top:12px">Bayar sekarang</a><?php endif; ?>
  </aside>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
