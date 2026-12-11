<?php
require __DIR__ . '/config.php';
$u = require_login();
expire_pending_orders();
$id = (int) ($_GET['id'] ?? 0);
$o = q('SELECT * FROM orders WHERE id = ? AND user_id = ?', [$id, $u['id']])->fetch();
if (!$o) { flash('error', 'Pesanan tidak ditemukan.'); redirect('orders.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $o['status'] === 'pending') {
    if (($_POST['action'] ?? '') === 'pay') {
        // Simulasi: di produksi, status ini diubah oleh callback payment gateway (Midtrans/Xendit)
        q("UPDATE orders SET status = 'paid', paid_at = NOW() WHERE id = ?", [$id]);
        add_tracking($id, 'paid', 'Pembayaran via ' . (PAYMENTS[$o['payment_method']] ?? $o['payment_method']) . ' terverifikasi');
        flash('success', 'Pembayaran berhasil! Pesananmu diteruskan ke penjual.');
        redirect('track.php?id=' . $id);
    }
    if (($_POST['action'] ?? '') === 'cancel') {
        cancel_order($id, 'Dibatalkan oleh pembeli');
        flash('info', 'Pesanan dibatalkan.');
        redirect('orders.php');
    }
}
if ($o['status'] !== 'pending') redirect('track.php?id=' . $id);

$deadline = date('Y-m-d\TH:i:s', strtotime($o['created_at']) + 86400);
$vaPrefix = ['bca_va' => '39358', 'mandiri_va' => '89508'][$o['payment_method']] ?? '';
$payCode = $vaPrefix ? $vaPrefix . preg_replace('/\D/', '', $o['recipient_phone']) : strtoupper(substr(md5($o['invoice']), 0, 12));
$pageTitle = 'Pembayaran';
require __DIR__ . '/partials/header.php';
?>
<div style="max-width:560px;margin:0 auto">
  <div class="card center">
    <p class="muted" style="margin:0">Selesaikan pembayaran dalam</p>
    <div class="timer" data-countdown="<?= $deadline ?>" style="justify-content:center;font-size:1.3rem;margin:10px 0"></div>
    <p class="small muted">Batas akhir <?= tgl(date('Y-m-d H:i:s', strtotime($o['created_at']) + 86400)) ?></p>
    <div class="pd-price"><div class="small muted">Total tagihan</div><div class="now"><?= rupiah($o['total']) ?></div></div>
  </div>

  <div class="card" style="margin-top:14px">
    <div class="sum-row"><span class="muted">Metode</span><b><?= e(PAYMENTS[$o['payment_method']] ?? $o['payment_method']) ?></b></div>
    <div class="sum-row"><span class="muted"><?= $vaPrefix ? 'Nomor Virtual Account' : 'Kode pembayaran' ?></span>
      <button class="promo-code" style="color:var(--brand-600)" data-copy="<?= e($payCode) ?>"><?= e($payCode) ?></button></div>
    <div class="sum-row"><span class="muted">No. pesanan</span><span><?= e($o['invoice']) ?></span></div>
    <ol class="small muted" style="padding-left:18px">
      <li>Buka aplikasi <?= e(PAYMENTS[$o['payment_method']] ?? '') ?> atau m-banking.</li>
      <li>Masukkan kode di atas dan pastikan nominal sesuai.</li>
      <li>Status pesanan berubah otomatis setelah pembayaran diterima.</li>
    </ol>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="pay">
      <button class="btn btn-primary btn-block">Saya sudah bayar (simulasi)</button></form>
    <form method="post" data-confirm="Batalkan pesanan ini?" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="action" value="cancel">
      <button class="btn btn-ghost btn-block">Batalkan pesanan</button></form>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
