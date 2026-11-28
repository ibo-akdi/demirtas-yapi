// Cihazdaki TAHMİNİ tutar (çevrimdışıyken satışçıya fikir vermek için).
// Kesin tutar sunucuda, web ile aynı InvoiceCalculator ile hesaplanır.
// Kuruş hassasiyeti için tamsayı aritmetiği kullanılır.
const toInt = (v, scale) => {
  const s = String(v ?? '0').replace(',', '.').trim();
  const [i, f = ''] = s.split('.');
  const neg = i.startsWith('-');
  const digits = (f + '0'.repeat(scale + 1)).slice(0, scale + 1);
  let n = parseInt((i.replace('-', '') || '0') + digits.slice(0, scale), 10);
  if (parseInt(digits[scale], 10) >= 5) n += 1;
  return neg ? -n : n;
};
const divRound = (a, b) => {
  const q = Math.floor(Math.abs(a) / b);
  const r = Math.abs(a) % b;
  const v = r * 2 >= b ? q + 1 : q;
  return a < 0 ? -v : v;
};

export function unitPrice(product, unit) {
  if (product.sale_price === null || product.sale_price === undefined) return null;
  const f = Number(product.units[unit] || 1);
  return (Number(product.sale_price) * f).toFixed(4);
}

export function estimate(lines, generalRate = '0') {
  let net1 = [];
  let gross = 0;
  let disc = 0;
  for (const l of lines) {
    const g = divRound(toInt(l.qty, 3) * toInt(l.price, 4), 100000);
    const d = divRound(g * toInt(l.discount || '0', 2), 10000);
    gross += g;
    disc += d;
    net1.push({ net: g - d, vat: toInt(l.vat, 2) });
  }
  const sum = net1.reduce((a, b) => a + b.net, 0);
  const general = divRound(sum * toInt(generalRate, 2), 10000);
  const net = sum - general;
  // KDV oran bazında (sunucu ile aynı yöntem)
  const groups = {};
  net1.forEach((x) => { groups[x.vat] = (groups[x.vat] || 0) + x.net; });
  let vat = 0;
  Object.entries(groups).forEach(([rate, base]) => {
    const share = sum ? base - divRound(general * base, sum) : base;
    vat += divRound(share * Number(rate), 10000);
  });
  return { gross: gross / 100, discount: (disc + general) / 100, net: net / 100, vat: vat / 100, total: (net + vat) / 100 };
}

export const tl = (n) =>
  Number(n || 0).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ₺';

export { toInt, divRound };
