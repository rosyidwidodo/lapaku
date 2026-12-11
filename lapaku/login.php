<?php
require __DIR__ . '/config.php';
if (user()) redirect(user()['role'] === 'admin' ? 'admin/index.php' : 'index.php');
$mode = ($_GET['as'] ?? $_POST['as'] ?? '') === 'admin' ? 'admin' : 'user';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = strtolower(trim($_POST['login'] ?? ''));
    $_SESSION['login_tries'] = ($_SESSION['login_tries'] ?? 0) + 1;
    if ($_SESSION['login_tries'] > 8) { flash('error', 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'); sleep(2); }
    $u = q('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1', [$login, $login])->fetch();
    if (!$u || !check_password($u, $_POST['password'] ?? '')) {
        flash('error', 'Username/email atau password salah.');
    } elseif (!$u['is_active']) {
        flash('error', 'Akun ini dinonaktifkan. Hubungi admin toko.');
    } elseif ($mode === 'admin' && $u['role'] !== 'admin') {
        flash('error', 'Akun ini bukan akun admin. Masuk lewat tab Pembeli.');
    } else {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id'];
        unset($_SESSION['login_tries']);
        $next = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        if ($u['role'] === 'admin' && $mode === 'admin') redirect('admin/index.php');
        redirect($next && str_starts_with($next, '/') && !str_contains($next, 'login.php') ? $next : 'index.php');
    }
}
$pageTitle = 'Masuk';
$mainClass = 'auth-wrap';
require __DIR__ . '/partials/header.php';
?>
<div class="auth">
  <div class="card">
    <h1>Masuk ke <?= APP_NAME ?></h1>
    <p class="muted" style="margin:0">Lanjutkan belanja dan pantau pesananmu.</p>
    <div class="tab-switch" role="tablist">
      <a href="?as=user" class="<?= $mode === 'user' ? 'active' : '' ?>">Pembeli</a>
      <a href="?as=admin" class="<?= $mode === 'admin' ? 'active' : '' ?>">Admin</a>
    </div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="as" value="<?= $mode ?>">
      <div class="field"><label for="em">Username atau email</label><input id="em" class="input" name="login" value="<?= e($login) ?>" autocomplete="username" autocapitalize="none" required autofocus></div>
      <div class="field"><label for="pw">Password</label><input id="pw" class="input" type="password" name="password" required></div>
      <div style="text-align:right;margin:-6px 0 14px"><a class="small" style="color:var(--brand-600)" href="<?= base_url('forgot.php') ?>">Lupa / ganti password?</a></div>
      <button class="btn btn-primary btn-block"><?= $mode === 'admin' ? 'Masuk sebagai admin' : 'Masuk' ?></button>
    </form>
    <?php if ($mode === 'user'): ?><p class="center small muted" style="margin-bottom:0">Belum punya akun? <a style="color:var(--brand-600);font-weight:600" href="<?= base_url('register.php') ?>">Daftar sekarang</a></p><?php endif; ?>
  </div>
  <p class="center small muted">Demo — Pembeli: user / user123 · Admin: admin / admin123</p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
