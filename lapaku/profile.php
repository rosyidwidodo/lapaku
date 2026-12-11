<?php
require __DIR__ . '/config.php';
$u = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'profile') {
        $name = trim($_POST['name'] ?? ''); $phone = trim($_POST['phone'] ?? '');
        if (mb_strlen($name) < 3 || !preg_match('/^[0-9+\- ]{9,16}$/', $phone)) flash('error', 'Nama minimal 3 huruf dan nomor HP harus valid.');
        else {
            q('UPDATE users SET name = ?, phone = ?, address = ?, city = ?, postal_code = ? WHERE id = ?',
                [$name, $phone, trim($_POST['address'] ?? ''), trim($_POST['city'] ?? ''), trim($_POST['postal_code'] ?? ''), $u['id']]);
            flash('success', 'Profil tersimpan.');
        }
    } elseif (($_POST['action'] ?? '') === 'account') {
        $un = strtolower(trim($_POST['username'] ?? ''));
        $em = strtolower(trim($_POST['email'] ?? ''));
        if (!check_password($u, $_POST['password'] ?? '')) flash('error', 'Password saat ini salah.');
        elseif (!valid_username($un)) flash('error', 'Username 3–30 karakter: huruf kecil, angka, titik, atau garis bawah.');
        elseif (username_taken($un, (int) $u['id'])) flash('error', 'Username sudah dipakai akun lain.');
        elseif (!filter_var($em, FILTER_VALIDATE_EMAIL)) flash('error', 'Format email tidak valid.');
        elseif (q('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$em, $u['id']])->fetch()) flash('error', 'Email sudah dipakai akun lain.');
        else {
            q('UPDATE users SET username = ?, email = ? WHERE id = ?', [$un, $em, $u['id']]);
            flash('success', 'Username dan email login tersimpan.');
        }
    } elseif (($_POST['action'] ?? '') === 'password') {
        $new = $_POST['new_password'] ?? '';
        if (!check_password($u, $_POST['old_password'] ?? '')) flash('error', 'Password lama salah.');
        elseif (strlen($new) < 6) flash('error', 'Password baru minimal 6 karakter.');
        elseif ($new !== ($_POST['confirm'] ?? '')) flash('error', 'Konfirmasi password tidak sama.');
        else { q('UPDATE users SET password = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]); flash('success', 'Password berhasil diganti.'); }
    }
    redirect('profile.php');
}
$pageTitle = 'Profil';
require __DIR__ . '/partials/header.php';
?>
<h1>Profil & alamat</h1>
<div class="layout-2">
  <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <div class="grid-2">
      <div class="field"><label>Nama lengkap</label><input class="input" name="name" value="<?= e($u['name']) ?>" required></div>
      <div class="field"><label>Nomor HP</label><input class="input" name="phone" value="<?= e($u['phone']) ?>" required></div>
    </div>
    <div class="field"><label>Alamat</label><textarea class="input" name="address"><?= e($u['address']) ?></textarea></div>
    <div class="grid-2">
      <div class="field"><label>Kota/Kabupaten</label><input class="input" name="city" value="<?= e($u['city']) ?>"></div>
      <div class="field"><label>Kode pos</label><input class="input" name="postal_code" value="<?= e($u['postal_code']) ?>"></div>
    </div>
    <button class="btn btn-primary">Simpan profil</button>
  </form>
  <div style="display:grid;gap:16px;align-content:start">
  <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="account">
    <h3>Akun login</h3>
    <div class="field"><label>Username</label><input class="input" name="username" value="<?= e($u['username']) ?>" pattern="[a-zA-Z0-9_.]{3,30}" autocapitalize="none" required></div>
    <div class="field"><label>Email</label><input class="input" type="email" name="email" value="<?= e($u['email']) ?>" required></div>
    <div class="field"><label>Password saat ini</label><input class="input" type="password" name="password" required></div>
    <button class="btn btn-soft btn-block">Simpan username & email</button>
  </form>
  <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="password">
    <h3>Ganti password</h3>
    <div class="field"><label>Password lama</label><input class="input" type="password" name="old_password" required></div>
    <div class="field"><label>Password baru</label><input class="input" type="password" name="new_password" minlength="6" required></div>
    <div class="field"><label>Ulangi password baru</label><input class="input" type="password" name="confirm" minlength="6" required></div>
    <button class="btn btn-soft btn-block">Ganti password</button>
  </form>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
