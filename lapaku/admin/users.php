<?php
require __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) $_POST['id'];
    $a = $_POST['action'] ?? '';
    if ($id === (int) $admin['id'] && in_array($a, ['toggle', 'role', 'delete'], true)) {
        flash('error', 'Kamu tidak bisa mengubah status akunmu sendiri.');
    } elseif ($a === 'toggle') {
        q('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [$id]); flash('success', 'Status akun diperbarui.');
    } elseif ($a === 'role') {
        q("UPDATE users SET role = IF(role = 'admin', 'user', 'admin') WHERE id = ?", [$id]); flash('success', 'Peran pengguna diperbarui.');
    } elseif ($a === 'reset') {
        $pw = trim($_POST['new_password'] ?? '');
        if (strlen($pw) < 6) flash('error', 'Password baru minimal 6 karakter.');
        else { q('UPDATE users SET password = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]); flash('success', 'Password pengguna direset.'); }
    } elseif ($a === 'delete') {
        q('DELETE FROM users WHERE id = ?', [$id]); flash('success', 'Pengguna dihapus. Riwayat pesanannya tetap tersimpan.');
    } elseif ($a === 'create') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $un = strtolower(trim($_POST['username'] ?? ''));
        if (!valid_username($un)) flash('error', 'Username 3–30 karakter: huruf kecil, angka, titik, atau garis bawah.');
        elseif (username_taken($un)) flash('error', 'Username sudah dipakai.');
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($_POST['password'] ?? '') < 6) flash('error', 'Email valid dan password minimal 6 karakter wajib diisi.');
        elseif (q('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) flash('error', 'Email sudah terdaftar.');
        else {
            q('INSERT INTO users (username, name, email, phone, password, role) VALUES (?,?,?,?,?,?)', [$un, trim($_POST['name']), $email, trim($_POST['phone']), password_hash($_POST['password'], PASSWORD_DEFAULT), $_POST['role'] === 'admin' ? 'admin' : 'user']);
            flash('success', 'Pengguna ditambahkan.');
        }
    }
    back('admin/users.php');
}

$s = trim($_GET['s'] ?? '');
$role = $_GET['role'] ?? '';
$w = ['1=1']; $p = [];
if ($s !== '') { $w[] = '(u.username LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%"); }
if (in_array($role, ['user', 'admin'], true)) { $w[] = 'u.role = ?'; $p[] = $role; }
$users = q('SELECT u.*, COUNT(o.id) orders, COALESCE(SUM(CASE WHEN o.status IN (' . PAID_STATUSES . ') THEN o.total END),0) spent
    FROM users u LEFT JOIN orders o ON o.user_id = u.id WHERE ' . implode(' AND ', $w) . ' GROUP BY u.id ORDER BY u.created_at DESC', $p)->fetchAll();

admin_header('Manajemen pengguna', 'users');
?>
<div class="card">
  <div class="toolbar">
    <form class="filters"><input class="input" name="s" value="<?= e($s) ?>" placeholder="Username, nama, email, HP">
      <select class="input" name="role" data-autosubmit><option value="">Semua peran</option><option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Pembeli</option><option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option></select>
      <button class="btn btn-ghost btn-sm">Cari</button></form>
    <button class="btn btn-primary btn-sm" data-open="userModal">+ Tambah pengguna</button>
  </div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Nama</th><th>Kontak</th><th>Peran</th><th>Pesanan</th><th>Total belanja</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    <?php foreach ($users as $x): ?>
      <tr><td><b><?= e($x['name']) ?></b><div class="small" style="color:var(--brand-600)">@<?= e($x['username']) ?></div><div class="small muted">Sejak <?= tgl($x['created_at'], false) ?></div></td>
        <td class="small"><?= e($x['email']) ?><br><?= e($x['phone']) ?></td>
        <td><span class="badge-status <?= $x['role'] === 'admin' ? 's-violet' : 's-gray' ?>"><?= $x['role'] === 'admin' ? 'Admin' : 'Pembeli' ?></span></td>
        <td><?= (int) $x['orders'] ?></td><td><?= rupiah($x['spent']) ?></td>
        <td><span class="badge-status <?= $x['is_active'] ? 's-green' : 's-red' ?>"><?= $x['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
        <td><div class="actions">
          <?php foreach (['toggle' => $x['is_active'] ? 'Nonaktifkan' : 'Aktifkan', 'role' => $x['role'] === 'admin' ? 'Jadikan pembeli' : 'Jadikan admin'] as $act => $lbl): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><input type="hidden" name="action" value="<?= $act ?>"><button class="btn btn-ghost btn-sm"><?= $lbl ?></button></form>
          <?php endforeach; ?>
          <form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><input type="hidden" name="action" value="reset">
            <input class="input" name="new_password" placeholder="Password baru" style="width:130px;min-height:34px;padding:4px 10px"><button class="btn btn-soft btn-sm">Reset</button></form>
          <form method="post" data-confirm="Hapus pengguna ini?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-danger btn-sm">Hapus</button></form>
        </div></td></tr>
    <?php endforeach; ?></tbody></table></div>
</div>

<div class="modal" id="userModal">
  <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="create"><input type="hidden" name="id" value="0">
    <div class="section-head"><h2 style="margin:0">Tambah pengguna</h2><button type="button" class="btn btn-ghost btn-sm" data-close>Tutup</button></div>
    <div class="grid-2">
      <div class="field"><label>Username</label><input class="input" name="username" pattern="[a-zA-Z0-9_.]{3,30}" required></div>
      <div class="field"><label>Nama</label><input class="input" name="name" required></div>
      <div class="field"><label>Email</label><input class="input" type="email" name="email" required></div>
      <div class="field"><label>Nomor HP</label><input class="input" name="phone" required></div>
      <div class="field"><label>Peran</label><select class="input" name="role"><option value="user">Pembeli</option><option value="admin">Admin</option></select></div>
      <div class="field"><label>Password</label><input class="input" type="password" name="password" minlength="6" required></div>
    </div>
    <button class="btn btn-primary">Simpan pengguna</button>
  </form>
</div>
<?php admin_footer(); ?>
