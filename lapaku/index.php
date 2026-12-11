<?php
require __DIR__ . '/config.php';

$q    = trim($_GET['q'] ?? '');
$cat  = (int) ($_GET['cat'] ?? 0);
$sort = $_GET['sort'] ?? 'new';
$page = max(1, (int) ($_GET['page'] ?? 1));
$per  = 20;

$where = ['p.is_active = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%");
}
if ($cat) { $where[] = 'p.category_id = ?'; $params[] = $cat; }
$w = implode(' AND ', $where);
$order = match ($sort) {
    'sold' => 'p.sold DESC', 'cheap' => 'final ASC', 'expensive' => 'final DESC', 'rating' => 'rating DESC, p.sold DESC',
    default => 'p.id DESC',
};
$total = (int) q("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $w", $params)->fetchColumn();
$pages = max(1, (int) ceil($total / $per));
$offset = ($page - 1) * $per;
$products = q("SELECT p.*, ROUND(p.price * (100 - p.discount_percent) / 100) AS final,
        COALESCE((SELECT AVG(rating) FROM reviews r WHERE r.product_id = p.id), 0) AS rating
    FROM products p LEFT JOIN categories c ON c.id = p.category_id
    WHERE $w ORDER BY $order LIMIT $per OFFSET $offset", $params)->fetchAll();

$categories = q('SELECT * FROM categories ORDER BY id')->fetchAll();
$isHome = $q === '' && !$cat && $page === 1;
if ($isHome) {
    $promos = q('SELECT * FROM promos WHERE is_active = 1 AND CURDATE() BETWEEN start_date AND end_date AND used < quota ORDER BY id LIMIT 3')->fetchAll();
    $flash = q('SELECT p.*, COALESCE((SELECT AVG(rating) FROM reviews r WHERE r.product_id = p.id),0) AS rating
        FROM products p WHERE is_active = 1 AND discount_percent >= 10 AND stock > 0 ORDER BY discount_percent DESC LIMIT 10')->fetchAll();
}
$qs = fn(array $extra) => '?' . http_build_query(array_filter(array_merge(['q' => $q, 'cat' => $cat ?: null, 'sort' => $sort !== 'new' ? $sort : null], $extra)));

$pageTitle = $q !== '' ? "Hasil pencarian \"$q\"" : 'Belanja Online';
require __DIR__ . '/partials/header.php';
?>

<?php if ($isHome && $promos): ?>
<section class="promo-strip" aria-label="Promo berjalan">
  <?php foreach ($promos as $i => $p): ?>
    <div class="promo promo-<?= e($p['color']) ?> <?= $i === 0 ? 'big' : '' ?>">
      <div>
        <h3><?= e($p['title']) ?></h3>
        <p><?= e($p['description']) ?></p>
      </div>
      <button type="button" class="promo-code" data-copy="<?= e($p['code']) ?>" title="Salin kode"><?= icon('tag', 16) ?><?= e($p['code']) ?></button>
    </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="section">
  <div class="chips">
    <a class="chip <?= !$cat ? 'active' : '' ?>" href="<?= e($qs(['cat' => null, 'page' => null])) ?>">Semua</a>
    <?php foreach ($categories as $c): ?>
      <a class="chip <?= $cat === (int) $c['id'] ? 'active' : '' ?>" href="<?= e($qs(['cat' => $c['id'], 'page' => null])) ?>"><span><?= e($c['icon']) ?></span><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($isHome && $flash): ?>
<section class="section flash">
  <div class="section-head">
    <div class="flash-title"><h2>Flash Sale</h2><span class="muted small">berakhir dalam</span>
      <div class="timer" data-countdown="<?= date('Y-m-d\T23:59:59') ?>"></div></div>
  </div>
  <div class="hscroll"><?php foreach ($flash as $p) echo product_card($p); ?></div>
</section>
<?php endif; ?>

<section class="section">
  <div class="toolbar">
    <h2 style="margin:0"><?= $q !== '' ? 'Hasil untuk “' . e($q) . '” <span class="muted small">(' . $total . ' produk)</span>' : ($isHome ? 'Rekomendasi untukmu' : 'Produk') ?></h2>
    <form method="get">
      <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
      <?php if ($cat): ?><input type="hidden" name="cat" value="<?= $cat ?>"><?php endif; ?>
      <select name="sort" class="input" style="min-height:38px;padding:6px 12px" data-autosubmit aria-label="Urutkan">
        <?php foreach (['new' => 'Terbaru', 'sold' => 'Terlaris', 'rating' => 'Rating tertinggi', 'cheap' => 'Harga terendah', 'expensive' => 'Harga tertinggi'] as $k => $v): ?>
          <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <?php if (!$products): ?>
    <div class="card empty"><div class="big">🔍</div><p>Produk yang kamu cari belum ada. Coba kata kunci lain atau lihat semua kategori.</p>
      <a class="btn btn-soft" href="<?= base_url('index.php') ?>">Lihat semua produk</a></div>
  <?php else: ?>
    <div class="p-grid"><?php foreach ($products as $p) echo product_card($p); ?></div>
    <?php if ($pages > 1): ?>
      <nav class="pagination"><?php for ($i = 1; $i <= $pages; $i++): ?>
        <a class="<?= $i === $page ? 'active' : '' ?>" href="<?= e($qs(['page' => $i])) ?>"><?= $i ?></a>
      <?php endfor; ?></nav>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
