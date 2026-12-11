<?php
require __DIR__ . '/config.php';
// Reset password dengan verifikasi email + nomor HP terdaftar.
// Di produksi, ganti dengan pengiriman OTP/tautan reset lewat email atau WhatsApp.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = strtolower(trim($_POST['login'] ?? ''));
    $phone = preg_replace('/\D/', '', $_POST['phone'] ?? '');
    $pass = $_POST['password'] ?? '';
    $u = q('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1', [$login, $login])->fetch();
    if (!$u || preg_replace('/\D/', '', $u['phone']) !== $phone) flash('error', 'Username/email dan nomor HP tidak cocok dengan akun mana pun.');
    elseif (strlen($pass) < 6) flash('error', 'Password baru minimal 6 karakter.');
    elseif ($pass !== ($_POST['confirm'] ?? '')) flash('error', 'Konfirmasi password tidak sama.');
    else {
        q('UPDATE users SET password = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
        flash('success', 'Password diganti. Silakan masuk dengan password baru.');
        redirect('login.php');
    }
    redirect('forgot.php');
}
$pageTitle = 'Ganti password';
$mainClass = 'auth-wrap';
require __DIR__ . '/partials/header.php';
?>
<div class="auth">
  <form method="post" class="card"><?= csrf_field() ?>
    <h1>Ganti password</h1>
    <p class="muted">Masukkan username atau email, lalu nomor HP yang terdaftar untuk verifikasi.</p>
    <div class="field"><label>Username atau email</label><input class="input" name="login" autocapitalize="none" required></div>
    <div class="field"><label>Nomor HP terdaftar</label><input class="input" name="phone" required></div>
    <div class="field"><label>Password baru</label><input class="input" type="password" name="password" minlength="6" required></div>
    <div class="field"><label>Ulangi password baru</label><input class="input" type="password" name="confirm" minlength="6" required></div>
    <button class="btn btn-primary btn-block">Simpan password baru</button>
    <p class="center small muted" style="margin-bottom:0"><a style="color:var(--brand-600);font-weight:600" href="<?= base_url('login.php') ?>">Kembali ke halaman masuk</a></p>
  </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
