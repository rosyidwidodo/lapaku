<?php
require __DIR__ . '/config.php';
$id = (int) ($_GET['id'] ?? 0);
$p = q('SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.is_active = 1', [$id])->fetch();
if (!$p) { flash('error', 'Produk tidak ditemukan.'); redirect('index.php'); }
$u = user();

// Pesanan selesai milik user yang berisi produk ini & belum diulas
$reviewOrder = null;
if ($u) {
    $reviewOrder = q("SELECT o.id FROM orders o JOIN order_items i ON i.order_id = o.id
        WHERE o.user_id = ? AND i.product_id = ? AND o.status = 'delivered'
          AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.order_id = o.id AND r.product_id = i.product_id AND r.user_id = o.user_id)
        LIMIT 1", [$u['id'], $id])->fetchColumn() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    require_login();
    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if (!$reviewOrder) flash('error', 'Ulasan hanya bisa diberikan setelah pesanan selesai.');
    elseif ($rating < 1 || $rating > 5) flash('error', 'Pilih rating 1 sampai 5 bintang.');
    else {
        q('INSERT INTO reviews (product_id, user_id, order_id, rating, comment) VALUES (?,?,?,?,?)', [$id, $u['id'], $reviewOrder, $rating, mb_substr($comment, 0, 1000)]);
        flash('success', 'Terima kasih! Ulasanmu sudah tayang.');
    }
    redirect('product.php?id=' . $id . '#ulasan');
}

$reviews = q('SELECT r.*, u.name FROM reviews r LEFT JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC', [$id])->fetchAll();
$count = count($reviews);
$avg = $count ? array_sum(array_column($reviews, 'rating')) / $count : 0;
$dist = array_fill(1, 5, 0);
foreach ($reviews as $r) $dist[(int) $r['rating']]++;
$fp = final_price($p);
$related = q('SELECT p.*, COALESCE((SELECT AVG(rating) FROM reviews r WHERE r.product_id = p.id),0) AS rating FROM products p
    WHERE p.category_id = ? AND p.id <> ? AND p.is_active = 1 ORDER BY p.sold DESC LIMIT 6', [$p['category_id'], $id])->fetchAll();

$pageTitle = $p['name'];
require __DIR__ . '/partials/header.php';
?>
<nav class="small muted" style="margin-bottom:14px"><a href="<?= base_url('index.php') ?>">Beranda</a> / <a href="<?= base_url('index.php?cat=' . (int) $p['category_id']) ?>"><?= e($p['cat_name'] ?? 'Lainnya') ?></a></nav>

<div class="pd section">
  <div class="pd-img"><img src="<?= e(product_img($p['image'])) ?>" alt="<?= e($p['name']) ?>"></div>
  <div>
    <h1><?= e($p['name']) ?></h1>
    <div class="small muted" style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
      <span><?= stars($avg) ?> <b style="color:var(--ink)"><?= number_format($avg, 1) ?></b> (<?= $count ?> ulasan)</span>
      <span><?= number_format($p['sold'], 0, ',', '.') ?> terjual</span>
    </div>
    <div class="pd-price">
      <?php if ($p['discount_percent'] > 0): ?><div><s><?= rupiah($p['price']) ?></s><span class="disc-tag" style="position:static"><?= (int) $p['discount_percent'] ?>% hemat</span></div><?php endif; ?>
      <div class="now"><?= rupiah($fp) ?></div>
    </div>

    <form action="<?= base_url('cart.php') ?>" method="post" data-ajax-cart>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="product_id" value="<?= $id ?>">
      <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
        <span class="muted">Jumlah</span>
        <div class="qty"><button data-step="-1" aria-label="Kurangi">−</button><input type="number" name="qty" value="1" min="1" max="<?= max(1, (int) $p['stock']) ?>"><button data-step="1" aria-label="Tambah">+</button></div>
        <span class="small <?= $p['stock'] <= 5 ? '' : 'muted' ?>" style="<?= $p['stock'] <= 5 ? 'color:var(--price)' : '' ?>">Stok tersisa <?= (int) $p['stock'] ?></span>
      </div>
      <div class="pd-actions mobile-buy">
        <button class="btn btn-soft" name="add" value="1" <?= $p['stock'] <= 0 ? 'disabled' : '' ?>><?= icon('cart', 18) ?>Masukkan keranjang</button>
        <button class="btn btn-primary" name="buy_now" value="1" <?= $p['stock'] <= 0 ? 'disabled' : '' ?>>Beli sekarang</button>
      </div>
    </form>

    <div class="card" style="margin-top:22px">
      <h3>Deskripsi produk</h3>
      <div class="desc muted"><?= e($p['description']) ?></div>
    </div>
  </div>
</div>

<section class="card section" id="ulasan">
  <h2>Rating & ulasan</h2>
  <div class="rating-sum" style="margin:14px 0 6px">
    <div class="rating-big"><b><?= number_format($avg, 1) ?></b><?= stars($avg, 'lg') ?><div class="small muted"><?= $count ?> ulasan</div></div>
    <div><?php for ($s = 5; $s >= 1; $s--): $pc = $count ? $dist[$s] / $count * 100 : 0; ?>
      <div class="bar"><span>★ <?= $s ?></span><i style="--w:<?= $pc ?>%"></i><span><?= $dist[$s] ?></span></div>
    <?php endfor; ?></div>
  </div>

  <?php if ($reviewOrder): ?>
    <form method="post" class="card" style="background:var(--surface-2);box-shadow:none;margin:16px 0">
      <?= csrf_field() ?><input type="hidden" name="action" value="review">
      <label>Bagaimana produk ini menurutmu?</label>
      <div class="rate-input"><?php for ($s = 5; $s >= 1; $s--): ?><input type="radio" id="r<?= $s ?>" name="rating" value="<?= $s ?>" required><label for="r<?= $s ?>" title="<?= $s ?> bintang">★</label><?php endfor; ?></div>
      <div class="field" style="margin-top:10px"><textarea class="input" name="comment" placeholder="Ceritakan kualitas, ukuran, atau pengirimannya"></textarea></div>
      <button class="btn btn-primary">Kirim ulasan</button>
    </form>
  <?php endif; ?>

  <?php if (!$reviews): ?><p class="muted">Belum ada ulasan. Pembeli yang pesanannya selesai bisa memberi ulasan pertama.</p><?php endif; ?>
  <?php foreach ($reviews as $r): ?>
    <div class="review">
      <div class="review-head"><span class="avatar"><?= e(mb_strtoupper(mb_substr($r['name'] ?? 'P', 0, 1))) ?></span>
        <div><b class="small"><?= e($r['name'] ?? 'Pengguna') ?></b><div><?= stars((float) $r['rating']) ?> <span class="small muted"><?= tgl($r['created_at'], false) ?></span></div></div></div>
      <?php if ($r['comment']): ?><p style="margin:0"><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>

<?php if ($related): ?>
<section class="section"><h2>Produk serupa</h2><div class="p-grid"><?php foreach ($related as $rp) echo product_card($rp); ?></div></section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
