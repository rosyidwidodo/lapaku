<?php
/* =========================================================
 *  KONFIGURASI — ubah sesuai server MySQL kamu
 * ========================================================= */
const DB_HOST = 'localhost';
const DB_NAME = 'lapaku';
const DB_USER = 'root';
const DB_PASS = '';
const APP_NAME = 'Lapaku';
// Isi jika deteksi otomatis URL keliru, contoh: '/lapaku'
const BASE_URL_OVERRIDE = '';

// Tahan output supaya peringatan PHP tidak merusak respons JSON
ob_start();
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Asia/Jakarta');

const STATUSES = [
    'pending'    => ['Belum Bayar', 'amber'],
    'paid'       => ['Dibayar', 'blue'],
    'processing' => ['Dikemas', 'violet'],
    'shipped'    => ['Dikirim', 'teal'],
    'delivered'  => ['Selesai', 'green'],
    'cancelled'  => ['Dibatalkan', 'red'],
];
const PAID_STATUSES = "'paid','processing','shipped','delivered'";
const COURIERS = [
    'jne'     => ['JNE Reguler', 15000, '2–4 hari'],
    'jnt'     => ['J&T Express', 12000, '2–3 hari'],
    'sicepat' => ['SiCepat REG', 10000, '2–4 hari'],
    'instant' => ['Kurir Instan', 25000, 'Hari ini'],
];
const PAYMENTS = [
    'bca_va'     => 'BCA Virtual Account',
    'mandiri_va' => 'Mandiri Virtual Account',
    'gopay'      => 'GoPay',
    'ovo'        => 'OVO',
    'qris'       => 'QRIS',
    'cod'        => 'COD (Bayar di Tempat)',
];

/* ------------------------- Database ------------------------- */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<h3 style="font-family:sans-serif">Koneksi database gagal.</h3><p style="font-family:sans-serif">Periksa pengaturan di <b>config.php</b> dan pastikan <b>database.sql</b> sudah di-import.<br><small>' . htmlspecialchars($e->getMessage()) . '</small></p>');
        }
    }
    return $pdo;
}
function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/* ------------------------- Helper umum ------------------------- */
function base_url(string $path = ''): string {
    static $base = null;
    if ($base === null) {
        if (BASE_URL_OVERRIDE !== '') {
            $base = rtrim(BASE_URL_OVERRIDE, '/');
        } else {
            $root = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
            $dir  = str_replace('\\', '/', __DIR__);
            $base = ($root !== '' && stripos($dir, $root) === 0) ? rtrim(substr($dir, strlen($root)), '/') : '';
        }
    }
    return $base . '/' . ltrim($path, '/');
}
function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function rupiah($n): string { return 'Rp' . number_format((float) $n, 0, ',', '.'); }
function redirect(string $to): void {
    if (!preg_match('~^(https?:)?/~', $to)) $to = base_url($to);
    header('Location: ' . $to);
    exit;
}
function back(string $fallback = 'index.php'): void {
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    redirect($ref !== '' ? $ref : $fallback);
}
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function is_ajax(): bool {
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
        || isset($_POST['ajax'])
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}
function json_out(array $data): void {
    while (ob_get_level() > 0) ob_end_clean();   // buang output lain (warning, spasi) sebelum JSON
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function tgl($dt, bool $time = true): string {
    if (!$dt) return '-';
    $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime((string) $dt);
    return date('j', $t) . ' ' . $bln[(int) date('n', $t)] . ' ' . date('Y', $t) . ($time ? ', ' . date('H:i', $t) : '');
}

/* ------------------------- Auth ------------------------- */
function user(): ?array {
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = q('SELECT * FROM users WHERE id = ? AND is_active = 1', [$_SESSION['uid']])->fetch() ?: null;
            if (!$u) unset($_SESSION['uid']);
        }
    }
    return $u;
}
function require_login(): array {
    $u = user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('info', 'Masuk dulu untuk melanjutkan.');
        redirect('login.php');
    }
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') { flash('error', 'Halaman ini khusus admin.'); redirect('index.php'); }
    return $u;
}
/** Cek password; data contoh "PLAIN:xxx" otomatis di-hash ulang dengan bcrypt. */
function check_password(array $u, string $pass): bool {
    if (str_starts_with($u['password'], 'PLAIN:')) {
        if (!hash_equals(substr($u['password'], 6), $pass)) return false;
        q('UPDATE users SET password = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
        return true;
    }
    return password_verify($pass, $u['password']);
}

/** Username: 3–30 karakter, huruf kecil, angka, titik, atau garis bawah. */
function valid_username(string $u): bool { return (bool) preg_match('/^[a-z0-9_.]{3,30}$/', $u); }
function username_taken(string $u, int $exceptId = 0): bool {
    return (bool) q('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$u, $exceptId])->fetch();
}

/* ------------------------- CSRF ------------------------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $tok = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals(csrf_token(), (string) $tok)) {
        if (is_ajax()) json_out(['ok' => false, 'message' => 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.']);
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

/* ------------------------- Toko ------------------------- */
function final_price(array $p): int { return (int) round($p['price'] * (100 - (int) $p['discount_percent']) / 100); }
function product_img(?string $img): string {
    if (!$img) return 'data:image/svg+xml;utf8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10" fill="#e6eeec"/></svg>');
    return preg_match('~^https?://~', $img) ? $img : base_url('uploads/' . $img);
}
function cart_count(): int {
    $u = user();
    return $u ? (int) q('SELECT COALESCE(SUM(qty),0) FROM carts WHERE user_id = ?', [$u['id']])->fetchColumn() : 0;
}
function status_badge(string $s): string {
    [$label, $color] = STATUSES[$s] ?? [$s, 'gray'];
    return '<span class="badge-status s-' . $color . '">' . e($label) . '</span>';
}
function stars(float $rating, string $cls = ''): string {
    $pct = max(0, min(100, $rating / 5 * 100));
    return '<span class="stars ' . $cls . '" style="--pct:' . $pct . '%" aria-label="Rating ' . number_format($rating, 1) . ' dari 5">★★★★★</span>';
}
function add_tracking(int $orderId, string $status, string $note): void {
    q('INSERT INTO order_tracking (order_id, status, note) VALUES (?,?,?)', [$orderId, $status, $note]);
}
function find_promo(string $code): ?array {
    $p = q("SELECT * FROM promos WHERE code = ? AND is_active = 1 AND CURDATE() BETWEEN start_date AND end_date AND used < quota",
        [strtoupper(trim($code))])->fetch();
    return $p ?: null;
}
function promo_discount(array $promo, int $subtotal): int {
    if ($subtotal < $promo['min_purchase']) return 0;
    $d = $promo['type'] === 'percent' ? (int) floor($subtotal * $promo['value'] / 100) : (int) $promo['value'];
    if ($promo['max_discount'] > 0) $d = min($d, (int) $promo['max_discount']);
    return min($d, $subtotal);
}
/** Batalkan pesanan & kembalikan stok. */
function cancel_order(int $id, string $note): void {
    $o = q('SELECT * FROM orders WHERE id = ?', [$id])->fetch();
    if (!$o || $o['status'] === 'cancelled') return;
    foreach (q('SELECT product_id, qty FROM order_items WHERE order_id = ?', [$id]) as $it) {
        if ($it['product_id']) q('UPDATE products SET stock = stock + ?, sold = GREATEST(sold - ?, 0) WHERE id = ?', [$it['qty'], $it['qty'], $it['product_id']]);
    }
    if ($o['promo_code']) q('UPDATE promos SET used = GREATEST(used - 1, 0) WHERE code = ?', [$o['promo_code']]);
    q("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$id]);
    add_tracking($id, 'cancelled', $note);
}
/** Pesanan belum dibayar > 24 jam otomatis dibatalkan. */
function expire_pending_orders(): void {
    foreach (q("SELECT id FROM orders WHERE status = 'pending' AND created_at < NOW() - INTERVAL 24 HOUR")->fetchAll() as $o) {
        cancel_order((int) $o['id'], 'Dibatalkan otomatis: batas waktu pembayaran habis');
    }
}

function icon(string $name, int $size = 20): string {
    $p = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'cart'   => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3.5h2.6l2.4 11.2a1.6 1.6 0 0 0 1.6 1.3h8.6a1.6 1.6 0 0 0 1.6-1.2l1.7-7.3H6"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'home'   => '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/>',
        'box'    => '<path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>',
        'truck'  => '<path d="M2 6h12v10H2z"/><path d="M14 9h4l3 3v4h-7"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'tag'    => '<path d="M3 12V4h8l10 10-8 8L3 12Z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'chart'  => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'users'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c1-3.5 3.5-5 6.5-5s5.5 1.5 6.5 5"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14c2.5 0 4 1.5 4.5 4"/>',
        'report' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/>',
        'logout' => '<path d="M15 4h4v16h-4"/><path d="M10 8 6 12l4 4M6 12h10"/>',
        'store'  => '<path d="M4 9h16l-1-5H5L4 9Z"/><path d="M5 9v11h14V9"/><path d="M10 20v-5h4v5"/>',
        'menu'   => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'check'  => '<path d="m5 12 5 5 9-10"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'pin'    => '<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/>',
        'wallet' => '<path d="M3 7h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H3z"/><path d="M3 7V5h13v2M16 13h2"/>',
        'trash'  => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
    ][$name] ?? '';
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Kartu produk untuk grid katalog. */
function product_card(array $p): string {
    $fp = final_price($p);
    $url = base_url('product.php?id=' . $p['id']);
    $disc = (int) $p['discount_percent'] > 0 ? '<span class="disc-tag">-' . (int) $p['discount_percent'] . '%</span>' : '';
    $old = (int) $p['discount_percent'] > 0 ? '<s>' . rupiah($p['price']) . '</s>' : '';
    $rating = isset($p['rating']) && $p['rating'] > 0 ? '<span class="mini-rate">★ ' . number_format((float) $p['rating'], 1) . '</span>' : '';
    $sold = $p['sold'] >= 1000 ? number_format($p['sold'] / 1000, 1, ',', '') . 'rb' : (int) $p['sold'];
    $soldout = $p['stock'] <= 0 ? '<span class="soldout">Stok habis</span>' : '';
    return '<a class="p-card" href="' . $url . '">
      <div class="p-img"><img loading="lazy" src="' . e(product_img($p['image'])) . '" alt="' . e($p['name']) . '">' . $disc . $soldout . '</div>
      <div class="p-body">
        <h3 class="p-name">' . e($p['name']) . '</h3>
        <div class="p-price">' . rupiah($fp) . '</div>
        <div class="p-old">' . $old . '</div>
        <div class="p-meta">' . $rating . '<span>' . $sold . ' terjual</span></div>
      </div></a>';
}
