// node --test test/   (React Native kodu ESM; burada data: URL ile içe aktarılır)
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const src = readFileSync(new URL('../src/calc.js', import.meta.url), 'utf8');
const { estimate } = await import('data:text/javascript,' + encodeURIComponent(src));

test('satır + genel iskonto ve KDV tahmini sunucu hesabıyla aynı (78.089,75)', () => {
  const r = estimate([{ qty: '100', price: '310.03', discount: '5', vat: '20' }, { qty: '1250', price: '29.56', discount: '0', vat: '20' }], '2');
  assert.equal(r.total, 78089.75);
});

test('KDV oran bazında hesaplanır', () => {
  const r = estimate([{ qty: '1', price: '100', discount: '0', vat: '20' }, { qty: '2', price: '50', discount: '0', vat: '10' }], '0');
  assert.equal(r.vat, 30);
  assert.equal(r.total, 230);
});
