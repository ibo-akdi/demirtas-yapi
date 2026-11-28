-- Demirtaş Yapı Market — veritabanı şeması
-- MySQL 8 / MariaDB 10.6+ ; utf8mb4_turkish_ci
-- Para alanları DECIMAL(15,2), miktarlar DECIMAL(15,3) (temel birim), birim fiyatlar DECIMAL(15,4).
-- Hesaplamalar PHP tarafında tamsayı (kuruş / binde-birim) aritmetiğiyle yapılır; float kullanılmaz.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------- kullanıcılar
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  role ENUM('patron','muhasebe','depo','satisci') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  failed_logins INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS api_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  device_name VARCHAR(100) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_used_at DATETIME NULL,
  expires_at DATETIME NOT NULL,
  revoked TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_tok_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- İşlem kaydı: kim, neyi, ne zaman ekledi / değiştirdi / sildi
CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(30) NOT NULL,           -- create | update | delete | login | login_failed | approve | reject | import | ...
  entity VARCHAR(50) NOT NULL,
  entity_id VARCHAR(50) NULL,
  old_values JSON NULL,
  new_values JSON NULL,
  ip VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY idx_audit_entity (entity, entity_id),
  KEY idx_audit_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(60) PRIMARY KEY,
  `value` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS sequences (
  name VARCHAR(30) NOT NULL,
  year SMALLINT NOT NULL,
  next_value INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (name, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ---------------------------------------------------------------- depolar
CREATE TABLE IF NOT EXISTS warehouses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(10) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ---------------------------------------------------------------- cari hesaplar
CREATE TABLE IF NOT EXISTS accounts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  title VARCHAR(200) NOT NULL,
  type ENUM('customer','supplier') NOT NULL,
  tax_number VARCHAR(11) NULL,
  tax_office VARCHAR(80) NULL,
  phone VARCHAR(20) NULL,
  email VARCHAR(120) NULL,
  city VARCHAR(40) NULL,
  district VARCHAR(40) NULL,
  address VARCHAR(255) NULL,
  currency CHAR(3) NOT NULL DEFAULT 'TRY',
  risk_limit DECIMAL(15,2) NULL,             -- NULL + risk_unlimited=0 => limit tanımsız (onay gerekir)
  risk_unlimited TINYINT(1) NOT NULL DEFAULT 0,
  payment_term_days INT NOT NULL DEFAULT 30,
  salesperson_id INT UNSIGNED NULL,
  sales_blocked TINYINT(1) NOT NULL DEFAULT 0,
  block_reason VARCHAR(255) NULL,
  e_invoice_registered TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  notes TEXT NULL,
  legacy_key VARCHAR(120) NULL UNIQUE,       -- tekrar çalıştırılabilir aktarım için kaynak kimliği
  legacy_rows VARCHAR(100) NULL,             -- Excel'deki kaynak satır numaraları
  legacy_codes VARCHAR(255) NULL,            -- birleştirilen eski kayıtların kodları
  last_legacy_activity DATE NULL,            -- Excel'deki 'Son İşlem Tarihi'
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_acc_tax (tax_number),
  KEY idx_acc_sales (salesperson_id),
  CONSTRAINT fk_acc_sales FOREIGN KEY (salesperson_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Cari hareketler. debit = borç (cari bize borçlanır), credit = alacak.
-- debit/credit hesabın kendi para biriminde; *_try alanları TL karşılığı.
CREATE TABLE IF NOT EXISTS account_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  movement_date DATE NOT NULL,
  due_date DATE NULL,
  type ENUM('opening','sales_invoice','purchase_invoice','collection','payment','cheque_return','fx_diff','adjustment') NOT NULL,
  source_type VARCHAR(30) NULL,
  source_id BIGINT UNSIGNED NULL,
  source_ref VARCHAR(64) NULL,               -- tekrar çalıştırılabilir aktarım için doğal anahtar
  description VARCHAR(255) NULL,
  currency CHAR(3) NOT NULL DEFAULT 'TRY',
  fx_rate DECIMAL(12,6) NOT NULL DEFAULT 1,
  debit DECIMAL(15,2) NOT NULL DEFAULT 0,
  credit DECIMAL(15,2) NOT NULL DEFAULT 0,
  debit_try DECIMAL(15,2) NOT NULL DEFAULT 0,
  credit_try DECIMAL(15,2) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_mov_ref (source_ref),
  KEY idx_mov_acc (account_id, movement_date),
  KEY idx_mov_src (source_type, source_id),
  CONSTRAINT fk_mov_acc FOREIGN KEY (account_id) REFERENCES accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS exchange_rates (
  rate_date DATE NOT NULL,
  currency CHAR(3) NOT NULL,
  forex_buying DECIMAL(12,6) NOT NULL,
  forex_selling DECIMAL(12,6) NOT NULL,
  source VARCHAR(30) NOT NULL DEFAULT 'TCMB',
  bulletin_date DATE NULL,                   -- kurun ait olduğu TCMB bülten tarihi (hafta sonu => cuma)
  fetched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (rate_date, currency)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ---------------------------------------------------------------- ürün ve stok
CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  category VARCHAR(60) NOT NULL,
  base_unit VARCHAR(10) NOT NULL,            -- stok bu birimde tutulur (KG, TORBA, ADET, M, M2 ...)
  purchase_price DECIMAL(15,4) NULL,         -- temel birim başına, KDV hariç
  sale_price DECIMAL(15,4) NULL,             -- temel birim başına, KDV hariç
  vat_rate DECIMAL(5,2) NOT NULL DEFAULT 20,
  critical_stock DECIMAL(15,3) NULL,
  barcode VARCHAR(20) NULL UNIQUE,
  supplier_id INT UNSIGNED NULL,
  avg_cost DECIMAL(15,4) NULL,               -- ağırlıklı ortalama maliyet
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  legacy_key VARCHAR(120) NULL UNIQUE,
  legacy_row INT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_prod_cat (category),
  CONSTRAINT fk_prod_sup FOREIGN KEY (supplier_id) REFERENCES accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Birim dönüşümü: 1 <unit> = factor <base_unit>.  (Çimento: TORBA temel, KG factor 0.02 ; Demir: KG temel, TON factor 1000)
CREATE TABLE IF NOT EXISTS product_units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  unit VARCHAR(10) NOT NULL,
  factor DECIMAL(18,8) NOT NULL,
  UNIQUE KEY uq_pu (product_id, unit),
  CONSTRAINT fk_pu_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Her stok değişikliği bir hareket. Geriye dönük stok = SUM(qty) WHERE movement_at <= tarih
CREATE TABLE IF NOT EXISTS stock_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  warehouse_id INT UNSIGNED NOT NULL,
  movement_at DATETIME NOT NULL,
  qty DECIMAL(15,3) NOT NULL,                -- temel birimde, işaretli (+ giriş / - çıkış)
  type ENUM('opening','purchase','sale','transfer_out','transfer_in','count_adjust','return_in','return_out') NOT NULL,
  unit_cost DECIMAL(15,4) NULL,
  source_type VARCHAR(30) NULL,
  source_id BIGINT UNSIGNED NULL,
  source_ref VARCHAR(64) NULL,
  note VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sm_ref (source_ref),
  KEY idx_sm_prod (product_id, warehouse_id, movement_at),
  KEY idx_sm_src (source_type, source_id),
  CONSTRAINT fk_sm_prod FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_sm_wh FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ---------------------------------------------------------------- sipariş
CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_no VARCHAR(20) NOT NULL UNIQUE,
  client_uuid CHAR(36) NULL UNIQUE,          -- mobilden gelen siparişin idempotency anahtarı
  account_id INT UNSIGNED NOT NULL,
  salesperson_id INT UNSIGNED NULL,
  warehouse_id INT UNSIGNED NOT NULL,
  order_date DATE NOT NULL,
  status ENUM('pending_approval','approved','partially_shipped','shipped','rejected','cancelled') NOT NULL,
  source ENUM('web','mobile') NOT NULL DEFAULT 'web',
  general_discount_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
  discount_total DECIMAL(15,2) NOT NULL DEFAULT 0,
  vat_total DECIMAL(15,2) NOT NULL DEFAULT 0,
  grand_total DECIMAL(15,2) NOT NULL DEFAULT 0,
  approval_reason VARCHAR(255) NULL,
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  decision_note VARCHAR(255) NULL,
  notes VARCHAR(500) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_ord_acc (account_id),
  KEY idx_ord_status (status),
  CONSTRAINT fk_ord_acc FOREIGN KEY (account_id) REFERENCES accounts(id),
  CONSTRAINT fk_ord_wh FOREIGN KEY (warehouse_id) REFERENCES warehouses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS order_lines (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  line_no INT NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  unit VARCHAR(10) NOT NULL,
  unit_factor DECIMAL(18,8) NOT NULL,
  qty DECIMAL(15,3) NOT NULL,                -- satış biriminde
  qty_base DECIMAL(15,3) NOT NULL,           -- temel birimde
  unit_price DECIMAL(15,4) NOT NULL,         -- satış birimi başına, KDV hariç
  discount_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
  vat_rate DECIMAL(5,2) NOT NULL,
  line_net DECIMAL(15,2) NOT NULL DEFAULT 0,     -- genel iskonto sonrası matrah
  line_total DECIMAL(15,2) NOT NULL DEFAULT 0,   -- KDV dahil satır tutarı (risk hesabı için)
  shipped_qty_base DECIMAL(15,3) NOT NULL DEFAULT 0,
  invoiced_qty_base DECIMAL(15,3) NOT NULL DEFAULT 0,
  CONSTRAINT fk_ol_ord FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_ol_prod FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ---------------------------------------------------------------- irsaliye
CREATE TABLE IF NOT EXISTS dispatches (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dispatch_no VARCHAR(20) NOT NULL UNIQUE,
  order_id INT UNSIGNED NULL,
  account_id INT UNSIGNED NOT NULL,
  warehouse_id INT UNSIGNED NOT NULL,
  dispatch_date DATE NOT NULL,
  invoice_id INT UNSIGNED NULL,
  notes VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_dsp_ord (order_id),
  CONSTRAINT fk_dsp_acc FOREIGN KEY (account_id) REFERENCES accounts(id),
  CONSTRAINT fk_dsp_ord FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS dispatch_lines (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dispatch_id INT UNSIGNED NOT NULL,
  order_line_id INT UNSIGNED NULL,
  product_id INT UNSIGNED NOT NULL,
  unit VARCHAR(10) NOT NULL,
  unit_factor DECIMAL(18,8) NOT NULL,
  qty DECIMAL(15,3) NOT NULL,
  qty_base DECIMAL(15,3) NOT NULL,
  unit_cost DECIMAL(15,4) NULL,
  CONSTRAINT fk_dl_dsp FOREIGN KEY (dispatch_id) REFERENCES dispatches(id) ON DELETE CASCADE,
  CONSTRAINT fk_dl_ol FOREIGN KEY (order_line_id) REFERENCES order_lines(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ---------------------------------------------------------------- fatura
CREATE TABLE IF NOT EXISTS invoices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_no CHAR(16) NOT NULL UNIQUE,       -- GİB formatı: 3 harf + yıl + 9 hane (DMR2026000000001)
  uuid CHAR(36) NOT NULL UNIQUE,
  direction ENUM('sales','purchase') NOT NULL,
  profile VARCHAR(20) NOT NULL DEFAULT 'TEMELFATURA',
  account_id INT UNSIGNED NOT NULL,
  warehouse_id INT UNSIGNED NOT NULL,
  invoice_date DATE NOT NULL,
  invoice_time TIME NOT NULL,
  due_date DATE NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'TRY',
  fx_rate DECIMAL(12,6) NOT NULL DEFAULT 1,
  general_discount_type ENUM('none','rate','amount') NOT NULL DEFAULT 'none',
  general_discount_value DECIMAL(15,2) NOT NULL DEFAULT 0,
  gross_total DECIMAL(15,2) NOT NULL,        -- iskontosuz satır toplamı
  line_discount_total DECIMAL(15,2) NOT NULL,
  general_discount_total DECIMAL(15,2) NOT NULL,
  net_total DECIMAL(15,2) NOT NULL,          -- KDV matrahı
  vat_total DECIMAL(15,2) NOT NULL,
  payable_total DECIMAL(15,2) NOT NULL,
  vat_breakdown JSON NOT NULL,               -- {"20":{"base":..,"vat":..},"10":{...}}
  supplier_invoice_no VARCHAR(30) NULL,      -- alış faturalarında tedarikçinin belge no'su
  notes VARCHAR(500) NULL,
  status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_inv_acc (account_id, invoice_date),
  KEY idx_inv_date (invoice_date),
  CONSTRAINT fk_inv_acc FOREIGN KEY (account_id) REFERENCES accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS invoice_lines (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT UNSIGNED NOT NULL,
  line_no INT NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  dispatch_line_id INT UNSIGNED NULL,
  order_line_id INT UNSIGNED NULL,
  description VARCHAR(200) NOT NULL,
  unit VARCHAR(10) NOT NULL,
  unit_factor DECIMAL(18,8) NOT NULL,
  qty DECIMAL(15,3) NOT NULL,
  qty_base DECIMAL(15,3) NOT NULL,
  unit_price DECIMAL(15,4) NOT NULL,
  gross_amount DECIMAL(15,2) NOT NULL,
  discount_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
  general_discount_share DECIMAL(15,2) NOT NULL DEFAULT 0,
  net_amount DECIMAL(15,2) NOT NULL,
  vat_rate DECIMAL(5,2) NOT NULL,
  vat_amount DECIMAL(15,2) NOT NULL,
  unit_cost DECIMAL(15,4) NULL,              -- temel birim maliyeti (kârlılık için)
  CONSTRAINT fk_il_inv FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
  CONSTRAINT fk_il_prod FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ---------------------------------------------------------------- tahsilat / ödeme / çek
CREATE TABLE IF NOT EXISTS cheques (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  direction ENUM('in','out') NOT NULL,        -- in: müşteri çeki (alınan), out: kendi çekimiz (verilen)
  account_id INT UNSIGNED NOT NULL,
  cheque_no VARCHAR(30) NOT NULL,
  bank_name VARCHAR(80) NOT NULL,
  due_date DATE NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'TRY',
  status ENUM('portfolio','collected','endorsed','bounced','paid') NOT NULL DEFAULT 'portfolio',
  endorsed_to_account_id INT UNSIGNED NULL,
  status_changed_at DATETIME NULL,
  notes VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cheque (direction, bank_name, cheque_no),
  KEY idx_chq_due (status, due_date),
  CONSTRAINT fk_chq_acc FOREIGN KEY (account_id) REFERENCES accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_no VARCHAR(20) NOT NULL UNIQUE,
  direction ENUM('in','out') NOT NULL,        -- in: tahsilat, out: tedarikçiye ödeme
  account_id INT UNSIGNED NOT NULL,
  method ENUM('cash','transfer','card','cheque') NOT NULL,
  payment_date DATE NOT NULL,
  amount DECIMAL(15,2) NOT NULL,              -- ödeme para biriminde
  currency CHAR(3) NOT NULL DEFAULT 'TRY',
  fx_rate DECIMAL(12,6) NOT NULL DEFAULT 1,
  amount_try DECIMAL(15,2) NOT NULL,
  cheque_id INT UNSIGNED NULL,
  description VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pay_date (payment_date),
  CONSTRAINT fk_pay_acc FOREIGN KEY (account_id) REFERENCES accounts(id),
  CONSTRAINT fk_pay_chq FOREIGN KEY (cheque_id) REFERENCES cheques(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ---------------------------------------------------------------- veri aktarımı
CREATE TABLE IF NOT EXISTS import_runs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  file_name VARCHAR(200) NOT NULL,
  file_sha256 CHAR(64) NOT NULL,
  run_by INT UNSIGNED NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at DATETIME NULL,
  summary JSON NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS import_issues (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  run_id INT UNSIGNED NOT NULL,
  sheet VARCHAR(20) NOT NULL,
  row_no INT NOT NULL,
  record_key VARCHAR(60) NULL,
  severity ENUM('rejected','fixed','warning') NOT NULL,
  field VARCHAR(40) NULL,
  original_value VARCHAR(255) NULL,
  new_value VARCHAR(255) NULL,
  message VARCHAR(500) NOT NULL,
  KEY idx_ii_run (run_id, sheet, row_no),
  CONSTRAINT fk_ii_run FOREIGN KEY (run_id) REFERENCES import_runs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- ---------------------------------------------------------------- tanıtım sitesi demo talepleri
CREATE TABLE IF NOT EXISTS demo_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  company VARCHAR(160) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(120) NULL,
  city VARCHAR(40) NULL,
  message VARCHAR(1000) NULL,
  utm_source VARCHAR(60) NULL,
  utm_medium VARCHAR(60) NULL,
  utm_campaign VARCHAR(100) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  username VARCHAR(50) NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_la (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

SET FOREIGN_KEY_CHECKS = 1;
