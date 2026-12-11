<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['HTTP_REFERER'] ?? base_url('cart.php');
        if (is_ajax()) json_out(['ok' => false, 'redirect' => base_url('login.php')]);
        flash('info', 'Masuk dulu untuk berbelanja.');
        redirect('login.php');
    }
    $action = $_POST['action'] ?? '';
    $pid = (int) ($_POST['product_id'] ?? 0);
    $qty = max(1, (int) ($_POST['qty'] ?? 1));
    $p = q('SELECT * FROM products WHERE id = ? AND is_active = 1', [$pid])->fetch();

    if ($action === 'add' && !$p) {
        if (is_ajax()) json_out(['ok' => false, 'message' => 'Produk tidak ditemukan atau sudah tidak dijual']);
        flash('error', 'Produk tidak ditemukan.');
        back('cart.php');
    }
    if ($action === 'add' && $p) {
        try {
            $inCart = (int) q('SELECT qty FROM carts WHERE user_id = ? AND product_id = ?', [$u['id'], $pid])->fetchColumn();
            $new = min($inCart + $qty, (int) $p['stock']);
            if ($new <= 0) $msg = 'Stok produk habis';
            elseif ($inCart > 0) {
                q('UPDATE carts SET qty = ? WHERE user_id = ? AND product_id = ?', [$new, $u['id'], $pid]);
            } else {
                q('INSERT INTO carts (user_id, product_id, qty) VALUES (?,?,?)', [$u['id'], $pid, $new]);
            }
            if ($new > 0) $msg = $new < $inCart + $qty ? 'Jumlah disesuaikan dengan stok tersedia' : 'Berhasil masuk keranjang';
        } catch (Throwable $ex) {
            if (is_ajax()) json_out(['ok' => false, 'message' => 'Gagal menyimpan ke keranjang: ' . $ex->getMessage()]);
            throw $ex;
        }
        if (isset($_POST['buy_now'])) redirect('checkout.php');
        if (is_ajax()) json_out(['ok' => $new > 0, 'message' => $msg, 'count' => cart_count()]);
        flash($new > 0 ? 'success' : 'error', $msg);
        back('cart.php');
    }
    if ($action === 'update' && $p) {
        q('UPDATE carts SET qty = ? WHERE user_id = ? AND product_id = ?', [min($qty, max(1, (int) $p['stock'])), $u['id'], $pid]);
    }
    if ($action === 'remove') {
        q('DELETE FROM carts WHERE user_id = ? AND product_id = ?', [$u['id'], $pid]);
        flash('success', 'Produk dihapus dari keranjang.');
    }
    redirect('cart.php');
}

$u = require_login();
$items = q('SELECT c.qty, p.* FROM carts c JOIN products p ON p.id = c.product_id WHERE c.user_id = ? ORDER BY c.id DESC', [$u['id']])->fetchAll();
$subtotal = 0; $saving = 0; $problem = false;
foreach ($items as $it) {
    $subtotal += final_price($it) * $it['qty'];
    $saving += ($it['price'] - final_price($it)) * $it['qty'];
    if (!$it['is_active'] || $it['stock'] < $it['qty']) $problem = true;
}
$pageTitle = 'Keranjang';
require __DIR__ . '/partials/header.php';
?>
<h1>Keranjang belanja</h1>
<?php if (!$items): ?>
  <div class="card empty"><div class="big">🛒</div><p>Keranjangmu masih kosong.</p><a class="btn btn-primary" href="<?= base_url('index.php') ?>">Mulai belanja</a></div>
<?php else: ?>
<div class="layout-2">
  <div class="card">
    <?php foreach ($items as $it): ?>
      <div class="line-item">
        <a href="<?= base_url('product.php?id=' . $it['id']) ?>"><img src="<?= e(product_img($it['image'])) ?>" alt=""></a>
        <div>
          <a href="<?= base_url('product.php?id=' . $it['id']) ?>" style="font-weight:600"><?= e($it['name']) ?></a>
          <div><b style="color:var(--price)"><?= rupiah(final_price($it)) ?></b> <?php if ($it['discount_percent'] > 0): ?><s class="small muted"><?= rupiah($it['price']) ?></s><?php endif; ?></div>
          <?php if ($it['stock'] < $it['qty']): ?><div class="small" style="color:var(--red)">Stok tinggal <?= (int) $it['stock'] ?>, kurangi jumlahnya</div><?php endif; ?>
          <form method="post" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="product_id" value="<?= $it['id'] ?>">
            <div class="qty"><button data-step="-1">−</button><input type="number" name="qty" value="<?= (int) $it['qty'] ?>" min="1" max="<?= max(1, (int) $it['stock']) ?>" data-autosubmit><button data-step="1">+</button></div>
          </form>
        </div>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= $it['id'] ?>">
          <button class="icon-btn" style="border:0;background:none;cursor:pointer;color:var(--muted)" aria-label="Hapus"><?= icon('trash') ?></button></form>
      </div>
    <?php endforeach; ?>
  </div>
  <aside class="card sticky">
    <h3>Ringkasan belanja</h3>
    <div class="sum-row"><span>Total harga (<?= array_sum(array_column($items, 'qty')) ?> barang)</span><span><?= rupiah($subtotal) ?></span></div>
    <?php if ($saving > 0): ?><div class="sum-row" style="color:var(--green)"><span>Kamu hemat</span><span><?= rupiah($saving) ?></span></div><?php endif; ?>
    <div class="sum-row sum-total"><span>Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
    <?php if ($problem): ?><button class="btn btn-primary btn-block" style="margin-top:14px" disabled>Checkout</button>
    <?php else: ?><a class="btn btn-primary btn-block" style="margin-top:14px" href="<?= base_url('checkout.php') ?>">Checkout</a><?php endif; ?>
    <p class="small muted center" style="margin-bottom:0">Voucher bisa dipakai di halaman checkout</p>
  </aside>
</div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
