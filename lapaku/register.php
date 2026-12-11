<?php
require __DIR__ . '/config.php';
if (user()) redirect('index.php');
$f = ['username' => '', 'name' => '', 'email' => '', 'phone' => '', 'address' => '', 'city' => '', 'postal_code' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    $f['email'] = strtolower($f['email']);
    $f['username'] = strtolower($f['username']);
    $pass = $_POST['password'] ?? '';
    $err = [];
    if (!valid_username($f['username'])) $err[] = 'Username 3–30 karakter: huruf kecil, angka, titik, atau garis bawah.';
    elseif (username_taken($f['username'])) $err[] = 'Username sudah dipakai, coba yang lain.';
    if (mb_strlen($f['name']) < 3) $err[] = 'Nama minimal 3 huruf.';
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
    elseif (q('SELECT 1 FROM users WHERE email = ?', [$f['email']])->fetch()) $err[] = 'Email sudah terdaftar. Silakan masuk atau ganti password.';
    if (!preg_match('/^[0-9+\- ]{9,16}$/', $f['phone'])) $err[] = 'Nomor HP tidak valid.';
    if (strlen($pass) < 6) $err[] = 'Password minimal 6 karakter.';
    if ($pass !== ($_POST['confirm'] ?? '')) $err[] = 'Konfirmasi password tidak sama.';
    if (!$err) {
        q('INSERT INTO users (username, name, email, phone, address, city, postal_code, password) VALUES (?,?,?,?,?,?,?,?)',
            [$f['username'], $f['name'], $f['email'], $f['phone'], $f['address'], $f['city'], $f['postal_code'], password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) db()->lastInsertId();
        flash('success', 'Akun berhasil dibuat. Selamat datang, ' . $f['name'] . '! Pakai kode BARU50 untuk belanja pertamamu.');
        redirect('index.php');
    }
    foreach ($err as $e1) flash('error', $e1);
}
$pageTitle = 'Daftar';
$mainClass = 'auth-wrap';
require __DIR__ . '/partials/header.php';
?>
<div class="auth" style="max-width:520px">
  <form method="post" class="card"><?= csrf_field() ?>
    <h1>Buat akun</h1>
    <p class="muted">Data ini dipakai otomatis saat kamu checkout.</p>
    <div class="grid-2">
      <div class="field"><label>Username</label><input class="input" name="username" value="<?= e($f['username']) ?>" placeholder="mis. budi_santoso" pattern="[a-zA-Z0-9_.]{3,30}" autocapitalize="none" required></div>
      <div class="field"><label>Nama lengkap</label><input class="input" name="name" value="<?= e($f['name']) ?>" required></div>
    </div>
    <div class="grid-2">
      <div class="field"><label>Email</label><input class="input" type="email" name="email" value="<?= e($f['email']) ?>" required></div>
      <div class="field"><label>Nomor HP</label><input class="input" name="phone" value="<?= e($f['phone']) ?>" placeholder="08xxxxxxxxxx" required></div>
    </div>
    <div class="field"><label>Alamat (opsional)</label><textarea class="input" name="address"><?= e($f['address']) ?></textarea></div>
    <div class="grid-2">
      <div class="field"><label>Kota</label><input class="input" name="city" value="<?= e($f['city']) ?>"></div>
      <div class="field"><label>Kode pos</label><input class="input" name="postal_code" value="<?= e($f['postal_code']) ?>"></div>
      <div class="field"><label>Password</label><input class="input" type="password" name="password" minlength="6" required></div>
      <div class="field"><label>Ulangi password</label><input class="input" type="password" name="confirm" minlength="6" required></div>
    </div>
    <button class="btn btn-primary btn-block">Daftar</button>
    <p class="center small muted" style="margin-bottom:0">Sudah punya akun? <a style="color:var(--brand-600);font-weight:600" href="<?= base_url('login.php') ?>">Masuk</a></p>
  </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
