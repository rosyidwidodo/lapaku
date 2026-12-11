<?php
require __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($a === 'save') {
        $catId = (int) ($_POST['category_id'] ?? 0) ?: null;
        if (trim($_POST['new_category'] ?? '') !== '') {
            q('INSERT INTO categories (name) VALUES (?)', [trim($_POST['new_category'])]);
            $catId = (int) db()->lastInsertId();
        }
        $data = [
            $catId, trim($_POST['name'] ?? ''), trim($_POST['description'] ?? ''), max(0, (int) $_POST['price']),
            min(90, max(0, (int) $_POST['discount_percent'])), max(0, (int) $_POST['stock']), isset($_POST['is_active']) ? 1 : 0,
        ];
        $image = trim($_POST['image_url'] ?? '') ?: null;
        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            $okType = in_array(@getimagesize($_FILES['image_file']['tmp_name'])[2] ?? 0, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true);
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || !$okType || $_FILES['image_file']['size'] > 2 * 1024 * 1024) {
                flash('error', 'Gambar harus JPG/PNG/WEBP dan maksimal 2 MB.');
                redirect('admin/products.php');
            }
            $image = 'p_' . bin2hex(random_bytes(6)) . '.' . $ext;
            move_uploaded_file($_FILES['image_file']['tmp_name'], __DIR__ . '/../uploads/' . $image);
        }
        if ($data[1] === '' || $data[3] <= 0) { flash('error', 'Nama dan harga produk wajib diisi.'); redirect('admin/products.php'); }
        if ($id) {
            $sql = 'UPDATE products SET category_id=?, name=?, description=?, price=?, discount_percent=?, stock=?, is_active=?' . ($image ? ', image=?' : '') . ' WHERE id=?';
            q($sql, array_merge($data, $image ? [$image] : [], [$id]));
            flash('success', 'Produk diperbarui.');
        } else {
            q('INSERT INTO products (category_id, name, description, price, discount_percent, stock, is_active, image) VALUES (?,?,?,?,?,?,?,?)', array_merge($data, [$image]));
            flash('success', 'Produk ditambahkan.');
        }
    } elseif ($a === 'stock') {
        q('UPDATE products SET stock = GREATEST(stock + ?, 0) WHERE id = ?', [(int) $_POST['delta'], $id]);
        flash('success', 'Stok diperbarui.');
    } elseif ($a === 'toggle') {
        q('UPDATE products SET is_active = 1 - is_active WHERE id = ?', [$id]);
    } elseif ($a === 'delete') {
        q('DELETE FROM products WHERE id = ?', [$id]);
        flash('success', 'Produk dihapus. Riwayat pesanan tetap tersimpan.');
    }
    if ($a === 'save') redirect('admin/products.php');
    back('admin/products.php');
}

$s = trim($_GET['s'] ?? '');
$stockFilter = $_GET['stock'] ?? '';
$w = ['1=1']; $p = [];
if ($s !== '') { $w[] = 'p.name LIKE ?'; $p[] = "%$s%"; }
if ($stockFilter === 'low') $w[] = 'p.stock <= 5';
$products = q('SELECT p.*, c.name cat FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE ' . implode(' AND ', $w) . ' ORDER BY p.id DESC', $p)->fetchAll();
$cats = q('SELECT * FROM categories ORDER BY name')->fetchAll();
$edit = isset($_GET['edit']) ? q('SELECT * FROM products WHERE id = ?', [(int) $_GET['edit']])->fetch() : null;
$f = $edit ?: ['id' => 0, 'category_id' => 0, 'name' => '', 'description' => '', 'price' => '', 'discount_percent' => 0, 'stock' => 0, 'image' => '', 'is_active' => 1];

admin_header('Produk & stok', 'products');
?>
<div class="card">
  <div class="toolbar">
    <form class="filters">
      <input class="input" name="s" value="<?= e($s) ?>" placeholder="Cari nama produk">
      <select class="input" name="stock" data-autosubmit><option value="">Semua stok</option><option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>Stok menipis (≤5)</option></select>
      <button class="btn btn-ghost btn-sm">Cari</button>
    </form>
    <a class="btn btn-primary btn-sm" href="?edit=0">+ Tambah produk</a>
  </div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Diskon</th><th>Stok</th><th>Terjual</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($products as $pr): ?>
      <tr>
        <td><div style="display:flex;gap:10px;align-items:center"><img class="thumb" src="<?= e(product_img($pr['image'])) ?>" alt=""><span style="max-width:240px"><?= e($pr['name']) ?></span></div></td>
        <td class="small"><?= e($pr['cat'] ?? '-') ?></td>
        <td><?= rupiah($pr['price']) ?><?php if ($pr['discount_percent']): ?><div class="small" style="color:var(--price)"><?= rupiah(final_price($pr)) ?></div><?php endif; ?></td>
        <td><?= $pr['discount_percent'] ? (int) $pr['discount_percent'] . '%' : '-' ?></td>
        <td>
          <form method="post" class="actions" style="align-items:center;flex-wrap:nowrap"><?= csrf_field() ?><input type="hidden" name="action" value="stock"><input type="hidden" name="id" value="<?= $pr['id'] ?>">
            <span class="<?= $pr['stock'] <= 5 ? 'stock-low' : '' ?>" style="min-width:28px"><?= (int) $pr['stock'] ?></span>
            <input class="input" type="number" name="delta" value="10" style="width:70px;min-height:32px;padding:4px 8px" aria-label="Jumlah perubahan stok">
            <button class="btn btn-soft btn-sm" title="Tambah/kurangi (pakai angka negatif)">±</button></form>
        </td>
        <td><?= (int) $pr['sold'] ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $pr['id'] ?>">
          <button class="badge-status <?= $pr['is_active'] ? 's-green' : 's-gray' ?>" style="border:0;cursor:pointer"><?= $pr['is_active'] ? 'Tayang' : 'Arsip' ?></button></form></td>
        <td><div class="actions"><a class="btn btn-ghost btn-sm" href="?edit=<?= $pr['id'] ?>">Ubah</a>
          <form method="post" data-confirm="Hapus produk ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $pr['id'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form></div></td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="modal <?= isset($_GET['edit']) ? 'open' : '' ?>" id="productModal">
  <form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?>
    <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
    <div class="section-head"><h2 style="margin:0"><?= $f['id'] ? 'Ubah produk' : 'Tambah produk' ?></h2><a class="btn btn-ghost btn-sm" href="<?= base_url('admin/products.php') ?>">Tutup</a></div>
    <div class="field"><label>Nama produk</label><input class="input" name="name" value="<?= e($f['name']) ?>" required></div>
    <div class="grid-2">
      <div class="field"><label>Kategori</label><select class="input" name="category_id"><option value="">- Pilih -</option>
        <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $f['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Atau kategori baru</label><input class="input" name="new_category" placeholder="Nama kategori baru"></div>
      <div class="field"><label>Harga (Rp)</label><input class="input" type="number" name="price" min="1" value="<?= e($f['price']) ?>" required></div>
      <div class="field"><label>Diskon produk (%)</label><input class="input" type="number" name="discount_percent" min="0" max="90" value="<?= (int) $f['discount_percent'] ?>"></div>
      <div class="field"><label>Stok</label><input class="input" type="number" name="stock" min="0" value="<?= (int) $f['stock'] ?>"></div>
      <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="is_active" <?= $f['is_active'] ? 'checked' : '' ?>> Tayangkan di toko</label></div>
    </div>
    <div class="field"><label>Deskripsi</label><textarea class="input" name="description" rows="5"><?= e($f['description']) ?></textarea></div>
    <div class="grid-2">
      <div class="field"><label>Unggah gambar</label><input class="input" type="file" name="image_file" accept="image/jpeg,image/png,image/webp"></div>
      <div class="field"><label>Atau URL gambar</label><input class="input" name="image_url" value="<?= e(preg_match('~^https?://~', (string) $f['image']) ? $f['image'] : '') ?>" placeholder="https://..."></div>
    </div>
    <button class="btn btn-primary">Simpan produk</button>
  </form>
</div>
<?php admin_footer(); ?>
