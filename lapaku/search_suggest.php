<?php
require __DIR__ . '/config.php';
$q = trim($_GET['q'] ?? '');
$out = [];
if (mb_strlen($q) >= 2) {
    $rows = q('SELECT id, name, image FROM products WHERE is_active = 1 AND name LIKE ? ORDER BY sold DESC LIMIT 6', ['%' . $q . '%'])->fetchAll();
    foreach ($rows as $r) $out[] = ['name' => $r['name'], 'img' => product_img($r['image']), 'url' => base_url('product.php?id=' . $r['id'])];
}
json_out($out);
