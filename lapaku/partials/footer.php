</main>
<footer class="footer">
  <div class="container" style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap">
    <div><b style="color:var(--ink)"><?= APP_NAME ?></b> · Belanja mudah, bayar aman, lacak sampai rumah.</div>
    <div>© <?= date('Y') ?> <?= APP_NAME ?></div>
  </div>
</footer>
<nav class="bottom-nav" aria-label="Navigasi utama">
  <a href="<?= base_url('index.php') ?>" class="<?= $current === 'index.php' ? 'active' : '' ?>"><?= icon('home', 22) ?>Beranda</a>
  <a href="<?= base_url('cart.php') ?>" class="<?= $current === 'cart.php' ? 'active' : '' ?>"><?= icon('cart', 22) ?><span class="count" data-cart-count data-n="<?= $cc ?>"><?= $cc ?></span>Keranjang</a>
  <a href="<?= base_url('orders.php') ?>" class="<?= in_array($current, ['orders.php', 'track.php', 'payment.php']) ? 'active' : '' ?>"><?= icon('box', 22) ?>Pesanan</a>
  <a href="<?= base_url($u ? 'profile.php' : 'login.php') ?>" class="<?= in_array($current, ['profile.php', 'login.php']) ? 'active' : '' ?>"><?= icon('user', 22) ?><?= $u ? 'Akun' : 'Masuk' ?></a>
</nav>
<script src="<?= base_url('assets/app.js') ?>"></script>
</body>
</html>
