-- Raporlama ve yapay zekâ asistanı için salt-okunur görünümler.
-- Asistan YALNIZCA bu görünümlere SELECT atabilir (Ai\SqlGuard beyaz listesi).

CREATE OR REPLACE VIEW v_ai_satislar AS
SELECT i.invoice_date AS tarih, i.invoice_no AS fatura_no, a.code AS cari_kodu, a.title AS musteri,
       u.full_name AS satisci, p.code AS urun_kodu, p.name AS urun, p.category AS kategori,
       il.qty AS miktar, il.unit AS birim, il.qty_base AS temel_miktar, p.base_unit AS temel_birim,
       il.net_amount AS tutar_kdv_haric, il.vat_amount AS kdv, (il.net_amount + il.vat_amount) AS tutar_kdv_dahil,
       ROUND(il.qty_base * COALESCE(il.unit_cost,0), 2) AS maliyet,
       il.net_amount - ROUND(il.qty_base * COALESCE(il.unit_cost,0), 2) AS kar
FROM invoice_lines il
JOIN invoices i ON i.id = il.invoice_id AND i.direction = 'sales' AND i.status = 'active'
JOIN accounts a ON a.id = i.account_id
JOIN products p ON p.id = il.product_id
LEFT JOIN users u ON u.id = a.salesperson_id;

CREATE OR REPLACE VIEW v_ai_cari_bakiyeler AS
SELECT a.code AS cari_kodu, a.title AS unvan, IF(a.type='customer','müşteri','tedarikçi') AS tip, a.city AS il,
       u.full_name AS satisci, a.currency AS doviz,
       COALESCE(SUM(m.debit - m.credit),0) AS bakiye_doviz,
       COALESCE(SUM(m.debit_try - m.credit_try),0) AS bakiye_tl,
       a.risk_limit AS risk_limiti, a.risk_unlimited AS limitsiz, a.sales_blocked AS satis_blokeli, a.is_active AS aktif
FROM accounts a
LEFT JOIN account_movements m ON m.account_id = a.id
LEFT JOIN users u ON u.id = a.salesperson_id
GROUP BY a.id;

CREATE OR REPLACE VIEW v_ai_cari_hareketler AS
SELECT m.movement_date AS tarih, m.due_date AS vade, a.code AS cari_kodu, a.title AS unvan,
       IF(a.type='customer','müşteri','tedarikçi') AS tip, m.type AS hareket_tipi, m.description AS aciklama,
       m.debit_try AS borc_tl, m.credit_try AS alacak_tl
FROM account_movements m JOIN accounts a ON a.id = m.account_id;

CREATE OR REPLACE VIEW v_ai_tahsilatlar AS
SELECT p.payment_date AS tarih, p.payment_no AS belge_no, a.title AS cari, IF(p.direction='in','tahsilat','ödeme') AS yon,
       p.method AS yontem, p.amount_try AS tutar_tl
FROM payments p JOIN accounts a ON a.id = p.account_id;

CREATE OR REPLACE VIEW v_ai_stok AS
SELECT p.code AS urun_kodu, p.name AS urun, p.category AS kategori, w.name AS depo, p.base_unit AS birim,
       COALESCE(SUM(s.qty),0) AS miktar, p.critical_stock AS kritik_stok, p.sale_price AS satis_fiyati, p.avg_cost AS ortalama_maliyet
FROM products p CROSS JOIN warehouses w
LEFT JOIN stock_movements s ON s.product_id = p.id AND s.warehouse_id = w.id
WHERE p.is_active = 1
GROUP BY p.id, w.id;

CREATE OR REPLACE VIEW v_ai_cekler AS
SELECT c.due_date AS vade, a.title AS cari, IF(c.direction='in','alınan','verilen') AS yon, c.bank_name AS banka,
       c.cheque_no AS cek_no, c.amount AS tutar, c.status AS durum
FROM cheques c JOIN accounts a ON a.id = c.account_id;

CREATE OR REPLACE VIEW v_ai_siparisler AS
SELECT o.order_date AS tarih, o.order_no AS siparis_no, a.title AS musteri, u.full_name AS satisci, o.status AS durum,
       o.grand_total AS tutar_kdv_dahil, o.source AS kaynak
FROM orders o JOIN accounts a ON a.id = o.account_id LEFT JOIN users u ON u.id = o.salesperson_id;
