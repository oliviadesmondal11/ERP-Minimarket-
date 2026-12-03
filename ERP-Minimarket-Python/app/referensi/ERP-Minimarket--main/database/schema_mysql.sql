-- =============================================================================
-- ERP PT RANTAU MART RIAU - MYSQL / MARIADB SCHEMA & SEED SCRIPT
-- Kompatibel dengan: MySQL 5.7+, MySQL 8.0+, MariaDB 10.4+ (XAMPP / Laragon / Standalone)
-- Karakteristik: Uang disimpan sebagai BIGINT Rupiah (Tanpa pembulatan floating point)
-- PPN: Efektif 11% (Perhitungan per baris round half-up)
-- 15 SKU Produk | 6 Pelanggan | 4 Pemasok | 3 Lokasi (WH-PKU, STORE-PKU, STORE-DUM)
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS erp_receipt_lines;
DROP TABLE IF EXISTS erp_receipts;
DROP TABLE IF EXISTS return_lines;
DROP TABLE IF EXISTS return_documents;
DROP TABLE IF EXISTS sales_order_sources;
DROP TABLE IF EXISTS sales_quotation_lines;
DROP TABLE IF EXISTS sales_quotations;
DROP TABLE IF EXISTS vendor_pricelist;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS pos_order_lines;
DROP TABLE IF EXISTS pos_orders;
DROP TABLE IF EXISTS pos_sessions;
DROP TABLE IF EXISTS account_payments;
DROP TABLE IF EXISTS account_journal_items;
DROP TABLE IF EXISTS account_journal_entries;
DROP TABLE IF EXISTS account_invoice_lines;
DROP TABLE IF EXISTS account_invoices;
DROP TABLE IF EXISTS chart_of_accounts;
DROP TABLE IF EXISTS stock_moves;
DROP TABLE IF EXISTS stock_quants;
DROP TABLE IF EXISTS purchase_order_lines;
DROP TABLE IF EXISTS purchase_orders;
DROP TABLE IF EXISTS sales_order_lines;
DROP TABLE IF EXISTS sales_orders;
DROP TABLE IF EXISTS crm_leads;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS product_categories;
DROP TABLE IF EXISTS partners;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Roles & Users
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO roles (id, code, name) VALUES
(1, 'sales', 'Sales & CRM'),
(2, 'warehouse', 'Warehouse & Logistik'),
(3, 'procurement', 'Procurement & Pembelian'),
(4, 'finance', 'Finance & Akuntansi'),
(5, 'cashier', 'Kasir POS & Toko'),
(6, 'owner', 'Direktur Operasional / Manajemen');

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (id, role_id, username, full_name, email, password_hash, is_active) VALUES
(1, 1, 'sales.putri', 'Putri Aulia', 'putri@rantaumart.co.id', 'password123', 1),
(2, 2, 'wh.deni', 'Deni Pratama', 'deni@rantaumart.co.id', 'password123', 1),
(3, 3, 'proc.mira', 'Mira Salsabila', 'mira@rantaumart.co.id', 'password123', 1),
(4, 4, 'fin.arif', 'Arif Firmansyah', 'arif@rantaumart.co.id', 'password123', 1),
(5, 5, 'pos.rani', 'Rani Oktaviani', 'rani@rantaumart.co.id', 'password123', 1),
(6, 6, 'owner.budi', 'Budi Haryanto', 'budi@rantaumart.co.id', 'password123', 1);

-- 2. Locations
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    city VARCHAR(50) NOT NULL,
    function VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO locations (id, code, name, city, function) VALUES
(1, 'WH-PKU', 'Gudang pusat Pekanbaru', 'Pekanbaru', 'Distribusi B2B & Penerimaan Vendor'),
(2, 'STORE-PKU', 'Minimarket RantauMart Pekanbaru', 'Pekanbaru', 'Penjualan Kasir POS Toko Pekanbaru'),
(3, 'STORE-DUM', 'Minimarket RantauMart Dumai', 'Dumai', 'Penjualan Kasir POS Toko Dumai');

-- 3. Partners (Customers & Vendors)
CREATE TABLE partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    partner_type ENUM('customer', 'vendor') NOT NULL,
    city VARCHAR(50) NOT NULL,
    credit_limit BIGINT DEFAULT 0,
    payment_terms VARCHAR(20) DEFAULT 'NET 30',
    goods VARCHAR(150) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO partners (id, code, name, partner_type, city, credit_limit, payment_terms, goods) VALUES
(1, 'C001', 'Warung Kopi Pasar', 'customer', 'Pekanbaru', 500000, 'NET 14', NULL),
(2, 'C002', 'CV Kantin Tunas', 'customer', 'Pekanbaru', 2000000, 'NET 30', NULL),
(3, 'C003', 'TK Harapan Keluarga', 'customer', 'Siak', 1000000, 'NET 14', NULL),
(4, 'C004', 'Grosir Mitra Dumai', 'customer', 'Dumai', 5000000, 'NET 30', NULL),
(5, 'C005', 'Ibu Ratna Puspita', 'customer', 'Pekanbaru', 0, 'COD', NULL),
(6, 'C006', 'PT Sudut Ritel', 'customer', 'Padang', 3000000, 'NET 30', NULL),
(7, 'V01', 'PT Pangan Pilihan', 'vendor', 'Pekanbaru', 0, 'NET 30', 'Makanan kemasan & biskuit'),
(8, 'V02', 'CV Tirta Susu', 'vendor', 'Medan', 0, 'NET 14', 'Minuman UHT dan air mineral'),
(9, 'V03', 'UD Sembako Bersama', 'vendor', 'Pekanbaru', 0, 'NET 30', 'Beras, gula, minyak'),
(10, 'V04', 'PT Rumah Bersih', 'vendor', 'Batam', 0, 'NET 14', 'Produk kebutuhan rumah tangga');

-- 4. Product Categories & Products
CREATE TABLE product_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO product_categories (id, code, name) VALUES
(1, 'BEV', 'Minuman & Air'),
(2, 'MILK', 'Susu UHT'),
(3, 'SNK', 'Biskuit & Makanan Ringan'),
(4, 'NOODLE', 'Mi Instan'),
(5, 'COF', 'Kopi Kemasan'),
(6, 'STAPLE', 'Sembako (Beras, Gula, Minyak)'),
(7, 'HPC', 'Kebutuhan Rumah Tangga & Pembersih');

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(30) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    size VARCHAR(20) NOT NULL,
    flavor VARCHAR(50) NOT NULL,
    unit VARCHAR(10) DEFAULT 'pcs',
    sales_price BIGINT NOT NULL,
    cost_price BIGINT NOT NULL,
    default_vendor_id INT NOT NULL,
    category_id INT NOT NULL,
    barcode VARCHAR(50) UNIQUE NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (default_vendor_id) REFERENCES partners(id),
    FOREIGN KEY (category_id) REFERENCES product_categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO products (id, sku, name, size, flavor, unit, sales_price, cost_price, default_vendor_id, category_id, barcode) VALUES
(1, 'AIR-600', 'Air mineral Nusa', '600 ml', 'Original', 'pcs', 4000, 2500, 8, 1, '8991001006001'),
(2, 'AIR-1500', 'Air mineral Nusa', '1,5 L', 'Original', 'pcs', 7500, 5000, 8, 1, '8991001015002'),
(3, 'MIL-COK-200', 'Susu UHT Segar', '200 ml', 'Cokelat', 'pcs', 7000, 4200, 8, 2, '8991002002001'),
(4, 'MIL-STR-200', 'Susu UHT Segar', '200 ml', 'Stroberi', 'pcs', 7000, 4200, 8, 2, '8991002002002'),
(5, 'MIL-PLN-1L', 'Susu UHT Segar', '1 L', 'Plain', 'pcs', 25000, 17500, 8, 2, '8991002010003'),
(6, 'BIS-COK-120', 'Biskuit Crispy', '120 g', 'Cokelat', 'pcs', 9500, 6000, 7, 3, '8991003001201'),
(7, 'BIS-VAN-120', 'Biskuit Crispy', '120 g', 'Vanila', 'pcs', 9500, 6000, 7, 3, '8991003001202'),
(8, 'MIE-GOR-80', 'Mi instan Hemat', '80 g', 'Goreng', 'pcs', 4200, 2800, 7, 4, '8991004000801'),
(9, 'MIE-KUA-80', 'Mi instan Hemat', '80 g', 'Kuah', 'pcs', 4200, 2800, 7, 4, '8991004000802'),
(10, 'KOP-SCH-20', 'Kopi instan sachet', '20 g', 'Original', 'pcs', 3500, 1900, 7, 5, '8991005000201'),
(11, 'GUL-1KG', 'Gula kemasan', '1 kg', 'Putih', 'pcs', 18000, 13000, 9, 6, '8991006001001'),
(12, 'BER-5KG', 'Beras premium', '5 kg', 'Premium', 'pcs', 76000, 60000, 9, 6, '8991006005002'),
(13, 'MIN-1L', 'Minyak goreng', '1 L', 'Botol', 'pcs', 20000, 14500, 9, 6, '8991006001003'),
(14, 'SAB-450', 'Sabun cair', '450 ml', 'Antibakteri', 'pcs', 22000, 14000, 10, 7, '8991007004501'),
(15, 'DET-800', 'Detergen bubuk', '800 g', 'Lemon', 'pcs', 24000, 15500, 10, 7, '8991007008002');

-- 5. Stock Quants (1500 pcs On-Hand, Valuasi Rp9.628.900)
CREATE TABLE stock_quants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    location_id INT NOT NULL,
    on_hand_qty INT DEFAULT 0,
    reserved_qty INT DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (location_id) REFERENCES locations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO stock_quants (id, product_id, location_id, on_hand_qty, reserved_qty) VALUES
(1, 1, 1, 80, 8), (2, 1, 2, 40, 0), (3, 1, 3, 20, 0),
(4, 2, 1, 50, 0), (5, 2, 2, 30, 0), (6, 2, 3, 20, 0),
(7, 3, 1, 50, 0), (8, 3, 2, 24, 0), (9, 3, 3, 12, 0),
(10, 4, 1, 50, 0), (11, 4, 2, 24, 0), (12, 4, 3, 12, 0),
(13, 5, 1, 20, 0), (14, 5, 2, 10, 0), (15, 5, 3, 8, 0),
(16, 6, 1, 50, 0), (17, 6, 2, 25, 0), (18, 6, 3, 10, 0),
(19, 7, 1, 50, 0), (20, 7, 2, 25, 0), (21, 7, 3, 10, 0),
(22, 8, 1, 120, 0), (23, 8, 2, 60, 0), (24, 8, 3, 40, 0),
(25, 9, 1, 120, 0), (26, 9, 2, 50, 0), (27, 9, 3, 30, 0),
(28, 10, 1, 100, 0), (29, 10, 2, 80, 0), (30, 10, 3, 40, 0),
(31, 11, 1, 30, 0), (32, 11, 2, 20, 0), (33, 11, 3, 10, 0),
(34, 12, 1, 15, 0), (35, 12, 2, 10, 0), (36, 12, 3, 5, 0),
(37, 13, 1, 30, 0), (38, 13, 2, 20, 0), (39, 13, 3, 10, 0),
(40, 14, 1, 20, 0), (41, 14, 2, 15, 0), (42, 14, 3, 10, 0),
(43, 15, 1, 20, 0), (44, 15, 2, 15, 0), (45, 15, 3, 10, 0);

-- 6. Chart of Accounts & Opening Balance
CREATE TABLE chart_of_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    type VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO chart_of_accounts (id, code, name, type) VALUES
(1, '1010', 'Bank BCA / Mandiri', 'Asset'),
(2, '1020', 'Kas Kasir Toko (POS Cash Drawer)', 'Asset'),
(3, '1100', 'Piutang Usaha (Trade Receivables)', 'Asset'),
(4, '1130', 'Persediaan Barang Dagang (Stock Valuation)', 'Asset'),
(5, '1140', 'PPN Masukan (Input VAT)', 'Asset'),
(6, '1150', 'Penerimaan Barang Belum Ditagih (Interim Received)', 'Liability / clearing'),
(7, '1190', 'Kliring Penjualan Kasir POS', 'Asset / clearing'),
(8, '2010', 'Utang Usaha (Accounts Payable)', 'Liability'),
(9, '2030', 'PPN Keluaran (Output VAT)', 'Liability'),
(10, '3010', 'Modal Awal (Opening Equity)', 'Equity'),
(11, '4010', 'Pendapatan Penjualan B2B', 'Revenue'),
(12, '4020', 'Pendapatan Penjualan Kasir POS', 'Revenue'),
(13, '4030', 'Retur & Potongan Penjualan', 'Contra Revenue'),
(14, '5010', 'Beban Pokok Penjualan (COGS)', 'Expense'),
(15, '5110', 'Selisih Harga Beli (Purchase Price Variance)', 'Expense'),
(16, '5130', 'Selisih Lebih / Kurang Kas (Cash Over/Short)', 'Expense or income'),
(17, '5140', 'Penyesuaian & Kerusakan Stok', 'Expense');

CREATE TABLE account_journal_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entry_number VARCHAR(50) UNIQUE NOT NULL,
    entry_date DATE NOT NULL,
    ref_doc VARCHAR(50) NOT NULL,
    memo VARCHAR(255) NOT NULL,
    is_posted TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE account_journal_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entry_id INT NOT NULL,
    account_id INT NOT NULL,
    partner_id INT NULL,
    debit BIGINT DEFAULT 0,
    credit BIGINT DEFAULT 0,
    FOREIGN KEY (entry_id) REFERENCES account_journal_entries(id),
    FOREIGN KEY (account_id) REFERENCES chart_of_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO account_journal_entries (id, entry_number, entry_date, ref_doc, memo, is_posted) VALUES
(1, 'JRNL/2026/00001', CURRENT_DATE(), 'OPENING_BALANCE', 'Jurnal Saldo Awal PT RantauMart Riau', 1);

INSERT INTO account_journal_items (id, entry_id, account_id, partner_id, debit, credit) VALUES
(1, 1, 4, NULL, 9628900, 0),
(2, 1, 3, 2, 888000, 0),
(3, 1, 1, NULL, 15000000, 0),
(4, 1, 2, NULL, 200000, 0),
(5, 1, 8, 7, 0, 555000),
(6, 1, 10, NULL, 0, 25161900);

-- 7. Invoices (Customer Invoice AR Rp888.000, Vendor Bill AP Rp555.000)
CREATE TABLE account_invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) UNIQUE NOT NULL,
    invoice_type ENUM('customer_invoice', 'vendor_bill', 'customer_refund', 'vendor_refund') NOT NULL,
    partner_id INT NOT NULL,
    reference_doc VARCHAR(50) NOT NULL,
    invoice_date DATE NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('draft', 'posted', 'paid', 'cancel') DEFAULT 'posted',
    amount_untaxed BIGINT DEFAULT 0,
    amount_tax BIGINT DEFAULT 0,
    amount_total BIGINT DEFAULT 0,
    amount_paid BIGINT DEFAULT 0,
    amount_residual BIGINT DEFAULT 0,
    FOREIGN KEY (partner_id) REFERENCES partners(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO account_invoices (id, invoice_number, invoice_type, partner_id, reference_doc, invoice_date, due_date, status, amount_untaxed, amount_tax, amount_total, amount_paid, amount_residual) VALUES
(1, 'INV/2026/00001', 'customer_invoice', 2, 'SALDO-AWAL-AR', DATE_SUB(CURRENT_DATE(), INTERVAL 10 DAY), DATE_ADD(CURRENT_DATE(), INTERVAL 20 DAY), 'posted', 800000, 88000, 888000, 0, 888000),
(2, 'BILL/2026/00001', 'vendor_bill', 7, 'SALDO-AWAL-AP', DATE_SUB(CURRENT_DATE(), INTERVAL 5 DAY), DATE_ADD(CURRENT_DATE(), INTERVAL 25 DAY), 'posted', 500000, 55000, 555000, 0, 555000);

-- 8. CRM Leads
CREATE TABLE crm_leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lead_number VARCHAR(50) UNIQUE NOT NULL,
    partner_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    expected_revenue BIGINT DEFAULT 0,
    stage VARCHAR(30) DEFAULT 'lead',
    FOREIGN KEY (partner_id) REFERENCES partners(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO crm_leads (id, lead_number, partner_id, name, expected_revenue, stage) VALUES
(1, 'LEAD-0001', 1, 'Pesanan Rutin Warung Kopi Pasar', 88800, 'lead');

-- 9. Sales Orders
CREATE TABLE sales_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    partner_id INT NOT NULL,
    location_id INT NOT NULL,
    order_date DATE NOT NULL,
    status VARCHAR(30) DEFAULT 'confirmed',
    subtotal BIGINT DEFAULT 32000,
    discount_amount BIGINT DEFAULT 0,
    tax_amount BIGINT DEFAULT 3520,
    grand_total BIGINT DEFAULT 35520,
    FOREIGN KEY (partner_id) REFERENCES partners(id),
    FOREIGN KEY (location_id) REFERENCES locations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE sales_order_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    ordered_qty INT NOT NULL,
    delivered_qty INT DEFAULT 0,
    invoiced_qty INT DEFAULT 0,
    unit_price BIGINT NOT NULL,
    discount_percent DECIMAL(5,2) DEFAULT 0,
    subtotal BIGINT NOT NULL,
    tax_amount BIGINT NOT NULL,
    total BIGINT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES sales_orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO sales_orders (id, order_number, partner_id, location_id, order_date, status, subtotal, discount_amount, tax_amount, grand_total) VALUES
(1, 'S00007', 1, 1, CURRENT_DATE(), 'confirmed', 32000, 0, 3520, 35520);

INSERT INTO sales_order_lines (id, order_id, product_id, ordered_qty, delivered_qty, invoiced_qty, unit_price, discount_percent, subtotal, tax_amount, total) VALUES
(1, 1, 1, 8, 0, 0, 4000, 0, 32000, 3520, 35520);

-- 10. Purchase Orders
CREATE TABLE purchase_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    po_number VARCHAR(50) UNIQUE NOT NULL,
    partner_id INT NOT NULL,
    location_id INT NOT NULL,
    order_date DATE NOT NULL,
    status VARCHAR(30) DEFAULT 'confirmed',
    subtotal BIGINT DEFAULT 90000,
    tax_amount BIGINT DEFAULT 9900,
    grand_total BIGINT DEFAULT 99900,
    FOREIGN KEY (partner_id) REFERENCES partners(id),
    FOREIGN KEY (location_id) REFERENCES locations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE purchase_order_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    po_id INT NOT NULL,
    product_id INT NOT NULL,
    ordered_qty INT NOT NULL,
    received_qty INT DEFAULT 0,
    accepted_qty INT DEFAULT 0,
    rejected_qty INT DEFAULT 0,
    billed_qty INT DEFAULT 0,
    unit_price BIGINT NOT NULL,
    subtotal BIGINT NOT NULL,
    tax_amount BIGINT NOT NULL,
    total BIGINT NOT NULL,
    FOREIGN KEY (po_id) REFERENCES purchase_orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO purchase_orders (id, po_number, partner_id, location_id, order_date, status, subtotal, tax_amount, grand_total) VALUES
(1, 'PO00007', 7, 1, CURRENT_DATE(), 'confirmed', 90000, 9900, 99900);

INSERT INTO purchase_order_lines (id, po_id, product_id, ordered_qty, received_qty, accepted_qty, rejected_qty, billed_qty, unit_price, subtotal, tax_amount, total) VALUES
(1, 1, 8, 30, 0, 0, 0, 0, 3000, 90000, 9900, 99900);

-- 11. POS Sessions & Orders
CREATE TABLE pos_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_number VARCHAR(50) UNIQUE NOT NULL,
    location_id INT NOT NULL,
    user_id INT NOT NULL,
    opening_cash BIGINT DEFAULT 200000,
    closing_cash BIGINT NULL,
    expected_cash BIGINT DEFAULT 200000,
    cash_variance BIGINT DEFAULT 0,
    status VARCHAR(30) DEFAULT 'opened',
    FOREIGN KEY (location_id) REFERENCES locations(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO pos_sessions (id, session_number, location_id, user_id, opening_cash, expected_cash, status) VALUES
(1, 'POS-SESSION-0001', 2, 5, 200000, 200000, 'opened');

CREATE TABLE pos_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    session_id INT NOT NULL,
    location_id INT NOT NULL,
    total_amount BIGINT NOT NULL,
    tax_amount BIGINT NOT NULL,
    grand_total BIGINT NOT NULL,
    cash_tendered BIGINT NOT NULL,
    change_amount BIGINT NOT NULL,
    payment_method VARCHAR(20) DEFAULT 'cash',
    status VARCHAR(20) DEFAULT 'paid',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES pos_sessions(id),
    FOREIGN KEY (location_id) REFERENCES locations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pos_order_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    qty INT NOT NULL,
    unit_price BIGINT NOT NULL,
    tax_amount BIGINT NOT NULL,
    subtotal BIGINT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES pos_orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. Audit Logs
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    actor_username VARCHAR(50) NOT NULL,
    action VARCHAR(50) NOT NULL,
    entity_name VARCHAR(50) NOT NULL,
    entity_id VARCHAR(50) NOT NULL,
    old_values TEXT NULL,
    new_values TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO audit_logs (id, actor_username, action, entity_name, entity_id, old_values, new_values, created_at) VALUES
(1, 'system', 'INISIALISASI_SISTEM', 'SISTEM', 'DATA_AWAL', NULL, 'Database master RantauMart (15 SKU produk, stok fisik 1.500 pcs, dan saldo awal) berhasil diinisialisasi.', CURRENT_TIMESTAMP);
