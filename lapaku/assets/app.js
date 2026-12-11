// Interaksi umum Lapaku
const CSRF = document.querySelector('meta[name="csrf"]')?.content || '';
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];

function toast(msg) {
  let t = $('.toast');
  if (!t) { t = document.createElement('div'); t.className = 'toast'; document.body.append(t); }
  t.textContent = msg; t.classList.add('show');
  clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove('show'), 2400);
}
const rupiah = n => 'Rp' + Math.round(n).toLocaleString('id-ID');

// Dropdown akun
$$('.dropdown>button').forEach(b => b.addEventListener('click', e => {
  e.stopPropagation(); b.parentElement.classList.toggle('open');
}));
document.addEventListener('click', () => $$('.dropdown.open').forEach(d => d.classList.remove('open')));

// Alert hilang otomatis
$$('[data-autoclose]').forEach(a => setTimeout(() => { a.style.opacity = 0; setTimeout(() => a.remove(), 400); }, 4500));

// Stepper jumlah
$$('.qty').forEach(q => {
  const inp = $('input', q), max = +inp.max || 999, min = +inp.min || 1;
  q.addEventListener('click', e => {
    const b = e.target.closest('button[data-step]'); if (!b) return;
    e.preventDefault();
    inp.value = Math.min(max, Math.max(min, (+inp.value || 1) + (+b.dataset.step)));
    inp.dispatchEvent(new Event('change', { bubbles: true }));
  });
});
$$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.requestSubmit()));

// Tambah ke keranjang tanpa reload
$$('form[data-ajax-cart]').forEach(f => f.addEventListener('submit', async e => {
  if (e.submitter && e.submitter.name === 'buy_now') return;
  e.preventDefault();
  const btn = e.submitter;
  if (btn) btn.disabled = true;
  const fd = new FormData(f);
  fd.append('ajax', '1');
  try {
    const res = await fetch(f.action, {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' }
    });
    const text = await res.text();
    let data;
    try { data = JSON.parse(text); }
    catch {
      // Server tidak membalas JSON: kirim form biasa supaya barang tetap masuk / error asli terlihat
      console.error('Respons keranjang bukan JSON:', text);
      f.submit();
      return;
    }
    if (data.redirect) { location.href = data.redirect; return; }
    toast(data.message || 'Gagal menambah ke keranjang');
    if (data.ok) $$('[data-cart-count]').forEach(c => { c.textContent = data.count; c.dataset.n = data.count; });
  } catch (err) {
    console.error(err);
    f.submit();
  } finally {
    if (btn) btn.disabled = false;
  }
}));

// Salin kode voucher
$$('[data-copy]').forEach(b => b.addEventListener('click', e => {
  e.preventDefault();
  navigator.clipboard?.writeText(b.dataset.copy);
  toast('Kode ' + b.dataset.copy + ' disalin');
}));

// Hitung mundur
$$('[data-countdown]').forEach(el => {
  const end = new Date(el.dataset.countdown).getTime();
  const tick = () => {
    let s = Math.max(0, Math.floor((end - Date.now()) / 1000));
    const p = [Math.floor(s / 3600), Math.floor(s % 3600 / 60), s % 60].map(v => String(v).padStart(2, '0'));
    el.innerHTML = p.map(v => `<span>${v}</span>`).join(':');
  };
  tick(); setInterval(tick, 1000);
});

// Saran pencarian
const sInput = $('#searchInput'), sBox = $('#suggestBox');
if (sInput && sBox) {
  let timer, idx = -1;
  sInput.addEventListener('input', () => {
    clearTimeout(timer);
    const v = sInput.value.trim();
    if (v.length < 2) { sBox.classList.remove('show'); return; }
    timer = setTimeout(async () => {
      const r = await fetch(sBox.dataset.url + '?q=' + encodeURIComponent(v));
      const items = await r.json();
      idx = -1;
      sBox.innerHTML = items.map(i => `<a href="${i.url}"><img src="${i.img}" alt=""><span>${i.name.replace(/[<>&]/g, '')}</span></a>`).join('');
      sBox.classList.toggle('show', items.length > 0);
    }, 220);
  });
  sInput.addEventListener('keydown', e => {
    const links = $$('a', sBox); if (!links.length) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      idx = (idx + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
      links.forEach((l, i) => l.classList.toggle('active', i === idx));
    } else if (e.key === 'Enter' && idx >= 0) { e.preventDefault(); links[idx].click(); }
  });
  document.addEventListener('click', e => { if (!e.target.closest('.search')) sBox.classList.remove('show'); });
}

// Ringkasan checkout dinamis
const co = $('#checkoutForm');
if (co) {
  const sub = +co.dataset.subtotal, disc = +co.dataset.discount;
  const upd = () => {
    const c = $('input[name="courier"]:checked', co);
    const ship = c ? +c.dataset.cost : 0;
    $('#sumShip').textContent = rupiah(ship);
    $('#sumTotal').textContent = rupiah(Math.max(0, sub - disc) + ship);
  };
  co.addEventListener('change', upd); upd();
}

// Konfirmasi aksi
$$('[data-confirm]').forEach(el => el.addEventListener('submit', e => { if (!confirm(el.dataset.confirm)) e.preventDefault(); }));
