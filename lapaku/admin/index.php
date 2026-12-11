<?php
require __DIR__ . '/_layout.php';
expire_pending_orders();

$today = q("SELECT COALESCE(SUM(total),0) s, COUNT(*) c FROM orders WHERE status IN (" . PAID_STATUSES . ") AND DATE(created_at) = CURDATE()")->fetch();
$month = q("SELECT COALESCE(SUM(total),0) s, COUNT(*) c FROM orders WHERE status IN (" . PAID_STATUSES . ") AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetch();
$customers = (int) q("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$lowStock = q('SELECT id, name, stock, image FROM products WHERE stock <= 5 AND is_active = 1 ORDER BY stock ASC LIMIT 6')->fetchAll();
$toProcess = (int) q("SELECT COUNT(*) FROM orders WHERE status IN ('paid','processing')")->fetchColumn();

// Grafik 14 hari terakhir
$rows = q("SELECT DATE(created_at) d, SUM(total) s, COUNT(*) c FROM orders WHERE status IN (" . PAID_STATUSES . ")
    AND created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(created_at)")->fetchAll();
$map = array_column($rows, null, 'd');
$labels = $rev = $cnt = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $labels[] = date('d/m', strtotime($d));
    $rev[] = (int) ($map[$d]['s'] ?? 0);
    $cnt[] = (int) ($map[$d]['c'] ?? 0);
}
$top = q("SELECT i.product_name, SUM(i.qty) q, SUM(i.qty * i.price) s FROM order_items i JOIN orders o ON o.id = i.order_id
    WHERE o.status IN (" . PAID_STATUSES . ") GROUP BY i.product_name ORDER BY q DESC LIMIT 5")->fetchAll();
$recent = q('SELECT o.*, u.name FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 8')->fetchAll();
$statusCount = q('SELECT status, COUNT(*) c FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

admin_header('Dashboard penjualan', 'index');
?>
<div class="stats">
  <div class="stat"><div class="ico ico-teal"><?= icon('wallet') ?></div><div><b><?= rupiah($today['s']) ?></b><span>Penjualan hari ini · <?= $today['c'] ?> pesanan</span></div></div>
  <div class="stat"><div class="ico ico-peach"><?= icon('chart') ?></div><div><b><?= rupiah($month['s']) ?></b><span>Bulan ini · <?= $month['c'] ?> pesanan</span></div></div>
  <div class="stat"><div class="ico ico-lilac"><?= icon('box') ?></div><div><b><?= $toProcess ?></b><span>Pesanan perlu diproses</span></div></div>
  <div class="stat"><div class="ico ico-amber"><?= icon('users') ?></div><div><b><?= $customers ?></b><span>Pelanggan terdaftar</span></div></div>
</div>

<div class="dash-grid">
  <section class="card"><div class="section-head"><h3 style="margin:0">Pendapatan 14 hari terakhir</h3></div><div style="height:280px"><canvas id="revChart"></canvas></div></section>
  <section class="card"><h3>Status pesanan</h3>
    <?php foreach (STATUSES as $k => [$label]): ?>
      <a class="sum-row" href="<?= base_url('admin/orders.php?status=' . $k) ?>"><?= status_badge($k) ?><b><?= (int) ($statusCount[$k] ?? 0) ?></b></a>
    <?php endforeach; ?>
  </section>
</div>

<div class="dash-grid">
  <section class="card"><div class="section-head"><h3 style="margin:0">Pesanan terbaru</h3><a class="btn btn-soft btn-sm" href="<?= base_url('admin/orders.php') ?>">Semua pesanan</a></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>Invoice</th><th>Pembeli</th><th>Total</th><th>Status</th><th>Waktu</th></tr></thead><tbody>
    <?php foreach ($recent as $o): ?>
      <tr><td><a style="font-weight:600;color:var(--brand-600)" href="<?= base_url('admin/orders.php?id=' . $o['id']) ?>"><?= e($o['invoice']) ?></a></td><td><?= e($o['name'] ?? $o['recipient_name']) ?></td><td><?= rupiah($o['total']) ?></td><td><?= status_badge($o['status']) ?></td><td class="small muted"><?= tgl($o['created_at']) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  </section>
  <div style="display:grid;gap:16px;align-content:start">
    <section class="card"><h3>Produk terlaris</h3>
      <?php foreach ($top as $i => $t): ?><div class="sum-row small"><span><?= $i + 1 ?>. <?= e(mb_strimwidth($t['product_name'], 0, 32, '…')) ?></span><b><?= (int) $t['q'] ?> pcs</b></div><?php endforeach; ?>
      <?php if (!$top): ?><p class="muted small">Belum ada penjualan.</p><?php endif; ?>
    </section>
    <section class="card"><h3>Stok menipis</h3>
      <?php foreach ($lowStock as $p): ?><a class="sum-row small" href="<?= base_url('admin/products.php?edit=' . $p['id']) ?>"><span><?= e(mb_strimwidth($p['name'], 0, 30, '…')) ?></span><span class="stock-low"><?= (int) $p['stock'] ?></span></a><?php endforeach; ?>
      <?php if (!$lowStock): ?><p class="muted small">Semua stok aman.</p><?php endif; ?>
    </section>
  </div>
</div>
<?php
$chart = '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script><script>
new Chart(document.getElementById("revChart"), {
  data: { labels: ' . json_encode($labels) . ', datasets: [
    { type: "line", label: "Pendapatan", data: ' . json_encode($rev) . ', borderColor: "#2e9c8b", backgroundColor: "rgba(46,156,139,.12)", fill: true, tension: .4, pointRadius: 3, yAxisID: "y" },
    { type: "bar", label: "Pesanan", data: ' . json_encode($cnt) . ', backgroundColor: "rgba(244,165,130,.55)", borderRadius: 6, yAxisID: "y1" } ] },
  options: { maintainAspectRatio: false, interaction: { mode: "index", intersect: false },
    plugins: { legend: { labels: { usePointStyle: true, font: { family: "Plus Jakarta Sans" } } },
      tooltip: { callbacks: { label: c => c.dataset.yAxisID === "y" ? " Rp" + c.parsed.y.toLocaleString("id-ID") : " " + c.parsed.y + " pesanan" } } },
    scales: { y: { ticks: { callback: v => "Rp" + (v / 1000).toLocaleString("id-ID") + "rb" }, grid: { color: "#eef3f1" } },
      y1: { position: "right", grid: { display: false }, ticks: { precision: 0 } }, x: { grid: { display: false } } } }
});</script>';
admin_footer($chart);
