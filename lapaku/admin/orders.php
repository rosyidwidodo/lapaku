<?php
require __DIR__ . '/_layout.php';
expire_pending_orders();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) $_POST['id'];
    $o = q('SELECT * FROM orders WHERE id = ?', [$id])->fetch();
    $new = $_POST['status'] ?? '';
    if ($o && isset(STATUSES[$new])) {
        $note = trim($_POST['note'] ?? '');
        $resi = trim($_POST['tracking_number'] ?? '') ?: $o['tracking_number'];
        if ($new === 'shipped' && !$resi) $resi = strtoupper(substr($o['courier'], 0, 3)) . date('ymd') . random_int(100000, 999999);
        if ($new === 'cancelled') {
            cancel_order($id, $note ?: 'Dibatalkan oleh penjual');
        } else {
            q('UPDATE orders SET status = ?, tracking_number = ?, paid_at = IF(? IN (' . PAID_STATUSES . ') AND paid_at IS NULL AND payment_method <> \'cod\', NOW(), paid_at) WHERE id = ?', [$new, $resi, $new, $id]);
            if ($new !== $o['status'] || $note !== '') {
                $default = [
                    'paid' => 'Pembayaran terverifikasi', 'processing' => 'Penjual sedang mengemas pesanan',
                    'shipped' => 'Paket diserahkan ke ' . (COURIERS[$o['courier']][0] ?? 'kurir') . ' dengan resi ' . $resi,
                    'delivered' => 'Paket telah diterima', 'pending' => 'Status dikembalikan ke menunggu pembayaran',
                ][$new] ?? 'Status diperbarui';
                add_tracking($id, $new, $note ?: $default);
            }
        }
        flash('success', 'Pesanan ' . $o['invoice'] . ' diperbarui.');
    }
    redirect('admin/orders.php?id=' . $id);
}

$detail = isset($_GET['id']) ? q('SELECT o.*, u.email, u.name AS uname FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?', [(int) $_GET['id']])->fetch() : null;

if ($detail) {
    $items = q('SELECT * FROM order_items WHERE order_id = ?', [$detail['id']])->fetchAll();
    $logs = q('SELECT * FROM order_tracking WHERE order_id = ? ORDER BY created_at DESC, id DESC', [$detail['id']])->fetchAll();
    admin_header('Pesanan ' . $detail['invoice'], 'orders'); ?>
    <a class="btn btn-ghost btn-sm" href="<?= base_url('admin/orders.php') ?>" style="margin-bottom:14px">‹ Kembali</a>
    <div class="layout-2">
      <div style="display:grid;gap:16px">
        <section class="card">
          <div class="section-head"><h3 style="margin:0">Data pembeli & pengiriman</h3><?= status_badge($detail['status']) ?></div>
          <div class="grid-2 small">
            <div><span class="muted">Akun pembeli</span><div><b><?= e($detail['uname'] ?? '(akun dihapus)') ?></b><br><?= e($detail['email'] ?? '') ?></div></div>
            <div><span class="muted">Penerima</span><div><b><?= e($detail['recipient_name']) ?></b><br><?= e($detail['recipient_phone']) ?></div></div>
            <div><span class="muted">Alamat</span><div><?= e($detail['shipping_address']) ?></div></div>
            <div><span class="muted">Kurir · Pembayaran</span><div><?= e(COURIERS[$detail['courier']][0] ?? $detail['courier']) ?> · <?= e(PAYMENTS[$detail['payment_method']] ?? $detail['payment_method']) ?></div></div>
          </div>
          <?php if ($detail['note']): ?><div class="alert alert-info" style="margin:14px 0 0">Catatan pembeli: <?= e($detail['note']) ?></div><?php endif; ?>
        </section>
        <section class="card"><h3>Produk</h3>
          <?php foreach ($items as $it): ?><div class="line-item"><img src="<?= e(product_img($it['product_image'])) ?>" alt=""><div><b><?= e($it['product_name']) ?></b><div class="small muted"><?= (int) $it['qty'] ?> × <?= rupiah($it['price']) ?></div></div><b><?= rupiah($it['qty'] * $it['price']) ?></b></div><?php endforeach; ?>
          <div class="sum-row"><span>Subtotal</span><span><?= rupiah($detail['subtotal']) ?></span></div>
          <div class="sum-row"><span>Ongkir</span><span><?= rupiah($detail['shipping_cost']) ?></span></div>
          <div class="sum-row"><span>Diskon <?= e($detail['promo_code']) ?></span><span>−<?= rupiah($detail['discount']) ?></span></div>
          <div class="sum-row sum-total"><span>Total</span><span><?= rupiah($detail['total']) ?></span></div>
        </section>
      </div>
      <div style="display:grid;gap:16px;align-content:start">
        <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $detail['id'] ?>">
          <h3>Perbarui status</h3>
          <div class="field"><label>Status</label><select class="input" name="status" <?= $detail['status'] === 'cancelled' ? 'disabled' : '' ?>>
            <?php foreach (STATUSES as $k => [$l]): ?><option value="<?= $k ?>" <?= $detail['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
          <div class="field"><label>No. resi</label><input class="input" name="tracking_number" value="<?= e($detail['tracking_number']) ?>" placeholder="Kosongkan untuk dibuat otomatis"></div>
          <div class="field"><label>Catatan tracking (opsional)</label><input class="input" name="note" placeholder="Mis. Paket transit di Hub Cakung"></div>
          <button class="btn btn-primary btn-block" <?= $detail['status'] === 'cancelled' ? 'disabled' : '' ?>>Simpan</button>
        </form>
        <section class="card"><h3>Riwayat</h3><ul class="timeline small"><?php foreach ($logs as $l): ?><li><b><?= e(STATUSES[$l['status']][0] ?? $l['status']) ?></b><div><?= e($l['note']) ?></div><div class="muted"><?= tgl($l['created_at']) ?></div></li><?php endforeach; ?></ul></section>
      </div>
    </div>
    <?php admin_footer();
    exit;
}

$status = $_GET['status'] ?? '';
$s = trim($_GET['s'] ?? '');
$w = ['1=1']; $p = [];
if (isset(STATUSES[$status])) { $w[] = 'o.status = ?'; $p[] = $status; }
if ($s !== '') { $w[] = '(o.invoice LIKE ? OR o.recipient_name LIKE ? OR u.email LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%"); }
$orders = q('SELECT o.*, u.name uname, (SELECT SUM(qty) FROM order_items i WHERE i.order_id = o.id) items FROM orders o LEFT JOIN users u ON u.id = o.user_id
    WHERE ' . implode(' AND ', $w) . ' ORDER BY o.created_at DESC LIMIT 200', $p)->fetchAll();

admin_header('Manajemen pesanan', 'orders');
?>
<div class="card">
  <div class="toolbar">
    <nav class="tabs" style="box-shadow:none;margin:0;padding:0">
      <a class="<?= $status === '' ? 'active' : '' ?>" href="?">Semua</a>
      <?php foreach (STATUSES as $k => [$l]): ?><a class="<?= $status === $k ? 'active' : '' ?>" href="?status=<?= $k ?>"><?= $l ?></a><?php endforeach; ?>
    </nav>
    <form class="filters"><input type="hidden" name="status" value="<?= e($status) ?>"><input class="input" name="s" value="<?= e($s) ?>" placeholder="Invoice, nama, email"><button class="btn btn-ghost btn-sm">Cari</button></form>
  </div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Invoice</th><th>Pembeli</th><th>Barang</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr><td><b><?= e($o['invoice']) ?></b></td><td><?= e($o['uname'] ?? $o['recipient_name']) ?></td><td><?= (int) $o['items'] ?></td><td><?= rupiah($o['total']) ?></td>
        <td class="small"><?= e(PAYMENTS[$o['payment_method']] ?? $o['payment_method']) ?></td><td><?= status_badge($o['status']) ?></td><td class="small muted"><?= tgl($o['created_at']) ?></td>
        <td><a class="btn btn-soft btn-sm" href="?id=<?= $o['id'] ?>">Kelola</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?><tr><td colspan="8" class="center muted">Tidak ada pesanan.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php admin_footer(); ?>
