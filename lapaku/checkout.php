<?php
require __DIR__ . '/config.php';
$u = require_login();

$loadItems = fn(bool $lock = false) => q('SELECT c.qty, p.* FROM carts c JOIN products p ON p.id = c.product_id WHERE c.user_id = ?' . ($lock ? ' FOR UPDATE' : ''), [$u['id']])->fetchAll();
$items = $loadItems();
if (!$items) { flash('info', 'Keranjangmu kosong.'); redirect('cart.php'); }

// Data penerima otomatis diambil dari profil user
$form = [
    'recipient_name'  => $_POST['recipient_name'] ?? $u['name'],
    'recipient_phone' => $_POST['recipient_phone'] ?? $u['phone'],
    'address'         => $_POST['address'] ?? trim(($u['address'] ?? '') . ($u['city'] ? ', ' . $u['city'] : '') . ($u['postal_code'] ? ' ' . $u['postal_code'] : '')),
    'courier'         => $_POST['courier'] ?? 'jne',
    'payment'         => $_POST['payment'] ?? 'bca_va',
    'voucher'         => strtoupper(trim($_POST['voucher'] ?? '')),
    'note'            => $_POST['note'] ?? '',
];
$subtotal = array_sum(array_map(fn($i) => final_price($i) * $i['qty'], $items));
$promo = null; $discount = 0; $voucherMsg = '';
if ($form['voucher'] !== '') {
    $promo = find_promo($form['voucher']);
    if (!$promo) $voucherMsg = 'Kode voucher tidak berlaku atau kuotanya habis.';
    elseif (($discount = promo_discount($promo, $subtotal)) === 0) { $voucherMsg = 'Minimal belanja ' . rupiah($promo['min_purchase']) . ' untuk voucher ini.'; $promo = null; }
    else $voucherMsg = 'Voucher dipakai: hemat ' . rupiah($discount);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'place') {
    $errors = [];
    if (mb_strlen(trim($form['recipient_name'])) < 3) $errors[] = 'Nama penerima wajib diisi.';
    if (!preg_match('/^[0-9+\- ]{9,16}$/', $form['recipient_phone'])) $errors[] = 'Nomor HP penerima tidak valid.';
    if (mb_strlen(trim($form['address'])) < 10) $errors[] = 'Alamat pengiriman terlalu singkat.';
    if (!isset(COURIERS[$form['courier']])) $errors[] = 'Pilih jasa pengiriman.';
    if (!isset(PAYMENTS[$form['payment']])) $errors[] = 'Pilih metode pembayaran.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $items = $loadItems(true);
            if (!$items) throw new RuntimeException('Keranjang kosong.');
            $subtotal = 0;
            foreach ($items as $it) {
                if (!$it['is_active'] || $it['stock'] < $it['qty']) throw new RuntimeException("Stok \"{$it['name']}\" tidak mencukupi.");
                $subtotal += final_price($it) * $it['qty'];
            }
            $discount = $promo ? promo_discount($promo, $subtotal) : 0;
            if (!$discount) $promo = null;
            $ship = COURIERS[$form['courier']][1];
            $total = max(0, $subtotal - $discount) + $ship;
            $invoice = 'INV/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3)));
            $isCod = $form['payment'] === 'cod';

            q('INSERT INTO orders (invoice, user_id, recipient_name, recipient_phone, shipping_address, courier, payment_method, promo_code, subtotal, discount, shipping_cost, total, note, status)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                $invoice, $u['id'], trim($form['recipient_name']), trim($form['recipient_phone']), trim($form['address']),
                $form['courier'], $form['payment'], $promo ? $promo['code'] : null, $subtotal, $discount, $ship, $total,
                mb_substr(trim($form['note']), 0, 255), $isCod ? 'processing' : 'pending',
            ]);
            $oid = (int) $pdo->lastInsertId();
            foreach ($items as $it) {
                q('INSERT INTO order_items (order_id, product_id, product_name, product_image, price, qty) VALUES (?,?,?,?,?,?)',
                    [$oid, $it['id'], $it['name'], $it['image'], final_price($it), $it['qty']]);
                q('UPDATE products SET stock = stock - ?, sold = sold + ? WHERE id = ?', [$it['qty'], $it['qty'], $it['id']]);
            }
            if ($promo) q('UPDATE promos SET used = used + 1 WHERE id = ?', [$promo['id']]);
            q('DELETE FROM carts WHERE user_id = ?', [$u['id']]);
            add_tracking($oid, 'pending', 'Pesanan dibuat');
            if ($isCod) add_tracking($oid, 'processing', 'Pesanan COD dikonfirmasi, penjual sedang mengemas');
            $pdo->commit();
            redirect($isCod ? 'track.php?id=' . $oid : 'payment.php?id=' . $oid);
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getMessage();
            $items = $loadItems();
            if (!$items) redirect('cart.php');
        }
    }
    foreach ($errors as $er) flash('error', $er);
}

$pageTitle = 'Checkout';
require __DIR__ . '/partials/header.php';
?>
<h1>Checkout</h1>
<form method="post" id="checkoutForm" class="layout-2" data-subtotal="<?= $subtotal ?>" data-discount="<?= $discount ?>">
  <?= csrf_field() ?>
  <div style="display:grid;gap:16px">
    <section class="card">
      <h3><?= icon('pin', 18) ?> Alamat pengiriman</h3>
      <p class="small muted">Diisi otomatis dari profilmu. Ubah di sini bila ingin dikirim ke alamat lain.</p>
      <div class="grid-2">
        <div class="field"><label for="rn">Nama penerima</label><input id="rn" class="input" name="recipient_name" value="<?= e($form['recipient_name']) ?>" required></div>
        <div class="field"><label for="rp">Nomor HP</label><input id="rp" class="input" name="recipient_phone" value="<?= e($form['recipient_phone']) ?>" required></div>
      </div>
      <div class="field" style="margin:0"><label for="ad">Alamat lengkap</label><textarea id="ad" class="input" name="address" required><?= e($form['address']) ?></textarea></div>
    </section>

    <section class="card">
      <h3><?= icon('box', 18) ?> Produk dipesan</h3>
      <?php foreach ($items as $it): ?>
        <div class="line-item"><img src="<?= e(product_img($it['image'])) ?>" alt="">
          <div><div style="font-weight:600"><?= e($it['name']) ?></div><div class="small muted"><?= (int) $it['qty'] ?> × <?= rupiah(final_price($it)) ?></div></div>
          <b><?= rupiah(final_price($it) * $it['qty']) ?></b></div>
      <?php endforeach; ?>
      <div class="field" style="margin:10px 0 0"><label for="nt">Catatan untuk penjual (opsional)</label><input id="nt" class="input" name="note" value="<?= e($form['note']) ?>" placeholder="Mis. warna cadangan, titip di satpam"></div>
    </section>

    <section class="card">
      <h3><?= icon('truck', 18) ?> Pengiriman</h3>
      <div class="opt-list">
        <?php foreach (COURIERS as $k => [$name, $cost, $eta]): ?>
          <label class="opt"><input type="radio" name="courier" value="<?= $k ?>" data-cost="<?= $cost ?>" <?= $form['courier'] === $k ? 'checked' : '' ?>><span><?= e($name) ?><br><span class="small muted">Estimasi <?= e($eta) ?></span></span><span class="right"><?= rupiah($cost) ?></span></label>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="card">
      <h3><?= icon('wallet', 18) ?> Metode pembayaran</h3>
      <div class="opt-list">
        <?php foreach (PAYMENTS as $k => $name): ?>
          <label class="opt"><input type="radio" name="payment" value="<?= $k ?>" <?= $form['payment'] === $k ? 'checked' : '' ?>><?= e($name) ?></label>
        <?php endforeach; ?>
      </div>
    </section>
  </div>

  <aside class="card sticky">
    <h3><?= icon('tag', 18) ?> Voucher</h3>
    <div style="display:flex;gap:8px">
      <input class="input" name="voucher" value="<?= e($form['voucher']) ?>" placeholder="Masukkan kode" style="text-transform:uppercase" aria-label="Kode voucher">
      <button class="btn btn-soft" name="action" value="voucher" formnovalidate>Pakai</button>
    </div>
    <?php if ($voucherMsg): ?><p class="small" style="color:<?= $promo ? 'var(--green)' : 'var(--red)' ?>;margin:6px 0 0"><?= e($voucherMsg) ?></p><?php endif; ?>
    <hr style="border:0;border-top:1px solid var(--line);margin:16px 0">
    <div class="sum-row"><span>Subtotal produk</span><span><?= rupiah($subtotal) ?></span></div>
    <div class="sum-row"><span>Ongkos kirim</span><span id="sumShip">-</span></div>
    <?php if ($discount): ?><div class="sum-row" style="color:var(--green)"><span>Diskon voucher</span><span>−<?= rupiah($discount) ?></span></div><?php endif; ?>
    <div class="sum-row sum-total"><span>Total tagihan</span><span id="sumTotal"><?= rupiah($subtotal - $discount) ?></span></div>
    <button class="btn btn-primary btn-block" name="action" value="place" style="margin-top:14px">Buat pesanan</button>
  </aside>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
