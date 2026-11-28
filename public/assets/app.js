/* Demirtaş — küçük yardımcı betikler. Hesaplar SUNUCUDA yapılır; burada yalnızca önizleme çağrılır. */
(function () {
  'use strict';
  const csrf = document.querySelector('meta[name=csrf]')?.content || '';
  const fmt = (v) => {
    const n = Number(v || 0);
    return n.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };

  // ---- onay isteyen formlar
  document.addEventListener('submit', (e) => {
    const m = e.target.getAttribute('data-confirm');
    if (m && !window.confirm(m)) e.preventDefault();
  });

  document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));

  // ---- asistan örnek soruları
  document.querySelectorAll('[data-fill]').forEach((b) => b.addEventListener('click', () => {
    const t = document.querySelector(b.getAttribute('data-target'));
    if (t) { t.value = b.getAttribute('data-fill'); t.focus(); }
  }));

  // ---- tahsilat formu: çek alanları
  const method = document.getElementById('method');
  if (method) {
    const toggle = () => document.querySelectorAll('.cheque-only').forEach((el) => { el.style.display = method.value === 'cheque' ? '' : 'none'; });
    method.addEventListener('change', toggle); toggle();
  }

  // ---- sevk formu: "kalanın tamamı" düğmesi
  document.querySelectorAll('[data-fill-all]').forEach((b) => b.addEventListener('click', () => {
    document.querySelectorAll('input[data-remaining]').forEach((i) => { i.value = i.getAttribute('data-remaining'); });
  }));

  // ---- tek ürün seçici (transfer / sayım)
  const single = document.getElementById('single-editor');
  if (single) {
    fetch(single.dataset.products, { credentials: 'same-origin' }).then((r) => r.json()).then((d) => {
      const map = new Map(); const dl = document.getElementById('product-list');
      d.products.forEach((p) => { const k = p.code + ' — ' + p.name; map.set(k, p); const o = document.createElement('option'); o.value = k; dl.appendChild(o); });
      const inp = single.querySelector('.sp-input');
      inp.addEventListener('change', () => {
        const p = map.get(inp.value); const unit = single.querySelector('.sp-unit'); unit.innerHTML = '';
        if (!p) { single.querySelector('.sp-id').value = ''; return; }
        single.querySelector('.sp-id').value = p.id;
        Object.keys(p.units).forEach((u) => { const o = document.createElement('option'); o.value = u; o.textContent = u; unit.appendChild(o); });
        const names = { 1: 'Merkez', 2: 'OSB' };
        single.querySelector('.sp-stock').textContent = Object.entries(p.stock || {}).map(([w, q]) => (names[w] || w) + ': ' + Number(q).toLocaleString('tr-TR')).join(' · ') + ' ' + p.base_unit;
      });
    });
  }

  // ---- satır editörü (sipariş / fatura / alış)
  const editor = document.getElementById('line-editor');
  if (!editor) return;
  const mode = editor.dataset.mode; // order | invoice | purchase
  const canPrice = editor.dataset.canPrice === '1';
  const tbody = editor.querySelector('tbody');
  const tpl = document.getElementById('line-tpl');
  let products = [];
  const byKey = new Map();

  fetch(editor.dataset.products, { credentials: 'same-origin' }).then((r) => r.json()).then((d) => {
    products = d.products;
    const dl = document.getElementById('product-list');
    products.forEach((p) => {
      const key = p.code + ' — ' + p.name;
      byKey.set(key, p);
      const o = document.createElement('option'); o.value = key; dl.appendChild(o);
    });
    addLine();
  });

  function addLine() {
    const tr = tpl.content.firstElementChild.cloneNode(true);
    const idx = tbody.children.length;
    tr.querySelectorAll('[data-name]').forEach((el) => { el.name = 'lines[' + idx + '][' + el.dataset.name + ']'; });
    tbody.appendChild(tr);
    const pin = tr.querySelector('.p-input');
    pin.addEventListener('change', () => onProduct(tr));
    tr.querySelectorAll('input,select').forEach((el) => el.addEventListener('input', schedule));
    tr.querySelector('.del').addEventListener('click', () => { tr.remove(); schedule(); });
    if (!canPrice && mode !== 'purchase') tr.querySelector('.price').readOnly = true;
  }
  document.getElementById('add-line').addEventListener('click', addLine);

  function onProduct(tr) {
    const p = byKey.get(tr.querySelector('.p-input').value);
    if (p && tr._product && tr._product.id === p.id) return; // aynı ürün: birim seçimini sıfırlama
    const unit = tr.querySelector('.unit');
    unit.innerHTML = '';
    if (!p) { tr.querySelector('.pid').value = ''; tr._product = null; return; }
    tr.querySelector('.pid').value = p.id;
    Object.keys(p.units).forEach((u) => { const o = document.createElement('option'); o.value = u; o.textContent = u; unit.appendChild(o); });
    const st = Object.values(p.stock || {}).reduce((a, b) => a + Number(b), 0);
    tr.querySelector('.stock').textContent = st.toLocaleString('tr-TR') + ' ' + p.base_unit;
    tr._product = p;
    setPrice(tr, p);
    if (!unit._bound) { unit.addEventListener('change', () => { if (tr._product) setPrice(tr, tr._product); schedule(); }); unit._bound = true; }
    schedule();
  }
  function setPrice(tr, p) {
    const u = tr.querySelector('.unit').value;
    const base = mode === 'purchase' ? p.purchase_price : p.sale_price;
    const f = Number(p.units[u] || 1);
    tr.querySelector('.price').value = base !== null && base !== undefined ? (Number(base) * f).toFixed(4).replace(/\.?0+$/, '') : '';
    tr.querySelector('.vat').textContent = '%' + Number(p.vat_rate);
  }

  let timer = null;
  function schedule() { clearTimeout(timer); timer = setTimeout(preview, 350); }
  editor.addEventListener('input', (e) => { if (e.target.closest('.gd')) schedule(); });
  document.querySelectorAll('.gd input, .gd select, #account_id').forEach((el) => el.addEventListener('change', schedule));

  function preview() {
    const form = editor.closest('form');
    const fd = new FormData(form);
    fd.set('_csrf', csrf);
    if (mode === 'purchase') fd.delete('account_id');
    const box = document.getElementById('preview');
    fetch(editor.dataset.preview, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf } })
      .then((r) => r.json().then((j) => ({ ok: r.ok, j })))
      .then(({ ok, j }) => {
        if (!ok) { box.innerHTML = '<div class="flash error">' + escapeHtml(j.error || 'Hesaplanamadı') + '</div>'; return; }
        const c = j.calc;
        const rows = [...tbody.children].filter((tr) => tr.querySelector('.pid').value);
        rows.forEach((tr, i) => { if (c.lines[i]) tr.querySelector('.total').textContent = fmt(c.lines[i].net_amount); });
        let vat = '';
        Object.entries(c.vat_breakdown).forEach(([r, b]) => { vat += '<tr><td>KDV %' + Number(r) + ' (matrah ' + fmt(b.base) + ')</td><td class="num">' + fmt(b.vat) + '</td></tr>'; });
        let risk = '';
        if (j.risk) {
          risk = j.risk.needs_approval
            ? '<div class="flash warning"><b>Patron onayına düşecek:</b> ' + j.risk.reasons.map(escapeHtml).join(' ') + '</div>'
            : '<div class="flash success">Risk uygun. Kullanılabilir limit: ' + (j.risk.available !== null ? fmt(j.risk.available) + ' TL' : 'limitsiz') + '</div>';
        }
        box.innerHTML = risk + '<table class="totals"><tr><td>Brüt</td><td class="num">' + fmt(c.gross_total) + '</td></tr>'
          + '<tr><td>Satır iskontosu</td><td class="num">−' + fmt(c.line_discount_total) + '</td></tr>'
          + '<tr><td>Genel iskonto</td><td class="num">−' + fmt(c.general_discount_total) + '</td></tr>'
          + '<tr><td>KDV matrahı</td><td class="num">' + fmt(c.net_total) + '</td></tr>' + vat
          + '<tr class="big"><td>Genel toplam</td><td class="num">' + fmt(c.payable_total) + '</td></tr></table>';
      }).catch(() => {});
  }
  function escapeHtml(s) { return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }
})();
