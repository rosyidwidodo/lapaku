<?php
require __DIR__ . '/_layout.php';

$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
$to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
$range = [$from . ' 00:00:00', $to . ' 23:59:59'];
$base = "FROM orders o WHERE o.status IN (" . PAID_STATUSES . ") AND o.created_at BETWEEN ? AND ?";

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-penjualan-' . $from . '-sd-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Invoice', 'Tanggal', 'Pembeli', 'Status', 'Pembayaran', 'Subtotal', 'Diskon', 'Ongkir', 'Total']);
    foreach (q("SELECT o.* $base ORDER BY o.created_at", $range) as $o) {
        fputcsv($out, [$o['invoice'], $o['created_at'], $o['recipient_name'], STATUSES[$o['status']][0], PAYMENTS[$o['payment_method']] ?? $o['payment_method'], $o['subtotal'], $o['discount'], $o['shipping_cost'], $o['total']]);
    }
    exit;
}

$sum = q("SELECT COUNT(*) orders, COALESCE(SUM(subtotal),0) subtotal, COALESCE(SUM(discount),0) discount, COALESCE(SUM(shipping_cost),0) ship, COALESCE(SUM(total),0) total $base", $range)->fetch();
$itemsSold = (int) q("SELECT COALESCE(SUM(i.qty),0) FROM order_items i JOIN orders o ON o.id = i.order_id WHERE o.status IN (" . PAID_STATUSES . ") AND o.created_at BETWEEN ? AND ?", $range)->fetchColumn();
$cancelled = (int) q("SELECT COUNT(*) FROM orders WHERE status = 'cancelled' AND created_at BETWEEN ? AND ?", $range)->fetchColumn();
$daily = q("SELECT DATE(o.created_at) d, COUNT(*) c, SUM(o.total) s $base GROUP BY DATE(o.created_at) ORDER BY d", $range)->fetchAll();
$byProduct = q("SELECT i.product_name, SUM(i.qty) q, SUM(i.qty * i.price) s FROM order_items i JOIN orders o ON o.id = i.order_id
    WHERE o.status IN (" . PAID_STATUSES . ") AND o.created_at BETWEEN ? AND ? GROUP BY i.product_name ORDER BY s DESC", $range)->fetchAll();
$byPay = q("SELECT o.payment_method m, COUNT(*) c, SUM(o.total) s $base GROUP BY o.payment_method ORDER BY s DESC", $range)->fetchAll();
$avg = $sum['orders'] ? $sum['total'] / $sum['orders'] : 0;

admin_header('Laporan penjualan', 'reports');
?>
<form class="card filters no-print" style="margin-bottom:16px">
  <label style="margin:0">Dari</label><input class="input" type="date" name="from" value="<?= e($from) ?>">
  <label style="margin:0">Sampai</label><input class="input" type="date" name="to" value="<?= e($to) ?>">
  <button class="btn btn-primary btn-sm">Tampilkan</button>
  <a class="btn btn-soft btn-sm" href="?from=<?= e($from) ?>&to=<?= e($to) ?>&export=csv">Unduh CSV (Excel)</a>
  <button type="button" class="btn btn-ghost btn-sm" onclick="window.print()">Cetak</button>
</form>
<p class="muted">Periode <?= tgl($from, false) ?> – <?= tgl($to, false) ?>. Hanya menghitung pesanan yang sudah dibayar.</p>

<div class="stats">
  <div class="stat"><div class="ico ico-teal"><?= icon('wallet') ?></div><div><b><?= rupiah($sum['total']) ?></b><span>Pendapatan kotor</span></div></div>
  <div class="stat"><div class="ico ico-peach"><?= icon('box') ?></div><div><b><?= (int) $sum['orders'] ?></b><span>Pesanan · <?= $itemsSold ?> barang</span></div></div>
  <div class="stat"><div class="ico ico-lilac"><?= icon('chart') ?></div><div><b><?= rupiah($avg) ?></b><span>Rata-rata per pesanan</span></div></div>
  <div class="stat"><div class="ico ico-amber"><?= icon('tag') ?></div><div><b><?= rupiah($sum['discount']) ?></b><span>Total diskon voucher · <?= $cancelled ?> batal</span></div></div>
</div>

<div class="dash-grid">
  <section class="card"><h3>Penjualan per hari</h3>
    <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Pesanan</th><th>Pendapatan</th></tr></thead><tbody>
      <?php foreach ($daily as $d): ?><tr><td><?= tgl($d['d'], false) ?></td><td><?= (int) $d['c'] ?></td><td><?= rupiah($d['s']) ?></td></tr><?php endforeach; ?>
      <?php if (!$daily): ?><tr><td colspan="3" class="center muted">Tidak ada penjualan di periode ini.</td></tr><?php endif; ?>
    </tbody><tfoot><tr><th>Total</th><th><?= (int) $sum['orders'] ?></th><th><?= rupiah($sum['total']) ?></th></tr></tfoot></table></div>
  </section>
  <section class="card"><h3>Per metode pembayaran</h3>
    <?php foreach ($byPay as $p): ?><div class="sum-row small"><span><?= e(PAYMENTS[$p['m']] ?? $p['m']) ?> (<?= (int) $p['c'] ?>)</span><b><?= rupiah($p['s']) ?></b></div><?php endforeach; ?>
    <hr style="border:0;border-top:1px solid var(--line)">
    <div class="sum-row small"><span>Subtotal produk</span><span><?= rupiah($sum['subtotal']) ?></span></div>
    <div class="sum-row small"><span>Ongkos kirim</span><span><?= rupiah($sum['ship']) ?></span></div>
    <div class="sum-row small"><span>Diskon</span><span>−<?= rupiah($sum['discount']) ?></span></div>
  </section>
</div>

<section class="card"><h3>Penjualan per produk</h3>
  <div class="table-wrap"><table class="table"><thead><tr><th>Produk</th><th>Terjual</th><th>Pendapatan</th><th>Kontribusi</th></tr></thead><tbody>
    <?php foreach ($byProduct as $p): $share = $sum['subtotal'] ? $p['s'] / $sum['subtotal'] * 100 : 0; ?>
      <tr><td><?= e($p['product_name']) ?></td><td><?= (int) $p['q'] ?></td><td><?= rupiah($p['s']) ?></td>
        <td><div class="bar" style="grid-template-columns:1fr 46px"><i style="--w:<?= round($share, 1) ?>%"></i><span><?= number_format($share, 1, ',', '') ?>%</span></div></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
</section>
<?php admin_footer(); ?>
