<?php
require __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($a === 'save') {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $_POST['code'] ?? ''));
        $d = [trim($_POST['title']), $code, trim($_POST['description']), $_POST['type'] === 'nominal' ? 'nominal' : 'percent',
            max(1, (int) $_POST['value']), max(0, (int) $_POST['min_purchase']), max(0, (int) $_POST['max_discount']), max(1, (int) $_POST['quota']),
            in_array($_POST['color'], ['teal', 'peach', 'lilac'], true) ? $_POST['color'] : 'teal', $_POST['start_date'], $_POST['end_date'], isset($_POST['is_active']) ? 1 : 0];
        if ($code === '' || $d[0] === '') flash('error', 'Judul dan kode promo wajib diisi.');
        elseif ($d[3] === 'percent' && $d[4] > 100) flash('error', 'Diskon persen maksimal 100.');
        elseif ($d[10] < $d[9]) flash('error', 'Tanggal berakhir harus setelah tanggal mulai.');
        else {
            try {
                if ($id) q('UPDATE promos SET title=?, code=?, description=?, type=?, value=?, min_purchase=?, max_discount=?, quota=?, color=?, start_date=?, end_date=?, is_active=? WHERE id=?', array_merge($d, [$id]));
                else q('INSERT INTO promos (title, code, description, type, value, min_purchase, max_discount, quota, color, start_date, end_date, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', $d);
                flash('success', 'Promo disimpan.');
            } catch (PDOException $ex) { flash('error', 'Kode promo sudah dipakai promo lain.'); }
        }
    } elseif ($a === 'toggle') {
        q('UPDATE promos SET is_active = 1 - is_active WHERE id = ?', [$id]);
    } elseif ($a === 'delete') {
        q('DELETE FROM promos WHERE id = ?', [$id]); flash('success', 'Promo dihapus.');
    } elseif ($a === 'bulk_discount') {
        $pct = min(90, max(0, (int) $_POST['percent']));
        $cat = (int) $_POST['category_id'];
        $n = $cat ? q('UPDATE products SET discount_percent = ? WHERE category_id = ?', [$pct, $cat])->rowCount()
                  : q('UPDATE products SET discount_percent = ?', [$pct])->rowCount();
        flash('success', "Diskon $pct% diterapkan ke $n produk. Produk diskon ≥10% otomatis tampil di Flash Sale.");
    }
    redirect('admin/promos.php');
}

$promos = q('SELECT * FROM promos ORDER BY id DESC')->fetchAll();
$cats = q('SELECT * FROM categories ORDER BY name')->fetchAll();
$edit = isset($_GET['edit']) ? q('SELECT * FROM promos WHERE id = ?', [(int) $_GET['edit']])->fetch() : null;
$f = $edit ?: ['id' => 0, 'title' => '', 'code' => '', 'description' => '', 'type' => 'percent', 'value' => 10, 'min_purchase' => 0, 'max_discount' => 0, 'quota' => 100, 'color' => 'teal', 'start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d', strtotime('+30 days')), 'is_active' => 1];
$today = date('Y-m-d');

admin_header('Manajemen promosi', 'promos');
?>
<div class="dash-grid">
  <section class="card">
    <div class="section-head"><h3 style="margin:0">Voucher & banner promo</h3><a class="btn btn-primary btn-sm" href="?edit=0">+ Buat promo</a></div>
    <p class="small muted">Tiga promo aktif teratas tampil sebagai banner di beranda. Pembeli memakai kodenya saat checkout.</p>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Promo</th><th>Potongan</th><th>Pemakaian</th><th>Periode</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($promos as $p):
        $live = $p['is_active'] && $today >= $p['start_date'] && $today <= $p['end_date'] && $p['used'] < $p['quota']; ?>
        <tr>
          <td><span class="promo-code promo-<?= e($p['color']) ?>" style="font-size:.8rem;padding:3px 9px"><?= e($p['code']) ?></span><div style="margin-top:4px"><b><?= e($p['title']) ?></b></div></td>
          <td class="small"><?= $p['type'] === 'percent' ? (int) $p['value'] . '%' . ($p['max_discount'] ? ' maks. ' . rupiah($p['max_discount']) : '') : rupiah($p['value']) ?><br><span class="muted">min. <?= rupiah($p['min_purchase']) ?></span></td>
          <td><?= (int) $p['used'] ?>/<?= (int) $p['quota'] ?></td>
          <td class="small"><?= tgl($p['start_date'], false) ?> –<br><?= tgl($p['end_date'], false) ?></td>
          <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button class="badge-status <?= $live ? 's-green' : 's-gray' ?>" style="border:0;cursor:pointer"><?= $live ? 'Berjalan' : ($p['is_active'] ? 'Di luar periode' : 'Nonaktif') ?></button></form></td>
          <td><div class="actions"><a class="btn btn-ghost btn-sm" href="?edit=<?= $p['id'] ?>">Ubah</a>
            <form method="post" data-confirm="Hapus promo ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form></div></td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
  </section>

  <form method="post" class="card" style="align-self:start"><?= csrf_field() ?><input type="hidden" name="action" value="bulk_discount">
    <h3>Diskon produk massal</h3>
    <p class="small muted">Terapkan diskon langsung ke harga produk. Isi 0 untuk menghapus diskon.</p>
    <div class="field"><label>Kategori</label><select class="input" name="category_id"><option value="0">Semua produk</option>
      <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Diskon (%)</label><input class="input" type="number" name="percent" min="0" max="90" value="10"></div>
    <button class="btn btn-peach btn-block">Terapkan diskon</button>
  </form>
</div>

<div class="modal <?= isset($_GET['edit']) ? 'open' : '' ?>">
  <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
    <div class="section-head"><h2 style="margin:0"><?= $f['id'] ? 'Ubah promo' : 'Buat promo' ?></h2><a class="btn btn-ghost btn-sm" href="<?= base_url('admin/promos.php') ?>">Tutup</a></div>
    <div class="grid-2">
      <div class="field"><label>Judul banner</label><input class="input" name="title" value="<?= e($f['title']) ?>" required></div>
      <div class="field"><label>Kode voucher</label><input class="input" name="code" value="<?= e($f['code']) ?>" style="text-transform:uppercase" required></div>
    </div>
    <div class="field"><label>Deskripsi singkat</label><input class="input" name="description" value="<?= e($f['description']) ?>"></div>
    <div class="grid-2">
      <div class="field"><label>Jenis potongan</label><select class="input" name="type"><option value="percent" <?= $f['type'] === 'percent' ? 'selected' : '' ?>>Persen (%)</option><option value="nominal" <?= $f['type'] === 'nominal' ? 'selected' : '' ?>>Nominal (Rp)</option></select></div>
      <div class="field"><label>Nilai potongan</label><input class="input" type="number" name="value" min="1" value="<?= (int) $f['value'] ?>"></div>
      <div class="field"><label>Minimal belanja (Rp)</label><input class="input" type="number" name="min_purchase" min="0" value="<?= (int) $f['min_purchase'] ?>"></div>
      <div class="field"><label>Maks. potongan (Rp, 0 = tanpa batas)</label><input class="input" type="number" name="max_discount" min="0" value="<?= (int) $f['max_discount'] ?>"></div>
      <div class="field"><label>Kuota pemakaian</label><input class="input" type="number" name="quota" min="1" value="<?= (int) $f['quota'] ?>"></div>
      <div class="field"><label>Warna banner</label><select class="input" name="color"><?php foreach (['teal' => 'Hijau mint', 'peach' => 'Peach', 'lilac' => 'Lilac'] as $k => $v): ?><option value="<?= $k ?>" <?= $f['color'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Mulai</label><input class="input" type="date" name="start_date" value="<?= e($f['start_date']) ?>" required></div>
      <div class="field"><label>Berakhir</label><input class="input" type="date" name="end_date" value="<?= e($f['end_date']) ?>" required></div>
    </div>
    <label class="check" style="margin-bottom:14px"><input type="checkbox" name="is_active" <?= $f['is_active'] ? 'checked' : '' ?>> Aktifkan promo</label>
    <button class="btn btn-primary">Simpan promo</button>
  </form>
</div>
<?php admin_footer(); ?>
