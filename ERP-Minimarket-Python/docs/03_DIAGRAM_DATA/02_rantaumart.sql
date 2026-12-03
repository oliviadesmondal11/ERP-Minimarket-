BEGIN TRANSACTION;
CREATE TABLE IF NOT EXISTS "account_invoices" (
	"id"	INTEGER,
	"invoice_number"	TEXT UNIQUE,
	"invoice_type"	TEXT,
	"partner_id"	INTEGER,
	"reference_doc"	TEXT,
	"invoice_date"	TEXT,
	"due_date"	TEXT,
	"status"	TEXT DEFAULT 'posted',
	"amount_untaxed"	INTEGER DEFAULT 0,
	"amount_tax"	INTEGER DEFAULT 0,
	"amount_total"	INTEGER DEFAULT 0,
	"amount_paid"	INTEGER DEFAULT 0,
	"amount_residual"	INTEGER DEFAULT 0,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("partner_id") REFERENCES "partners"("id")
);
CREATE TABLE IF NOT EXISTS "account_journal_entries" (
	"id"	INTEGER,
	"entry_number"	TEXT UNIQUE,
	"entry_date"	TEXT,
	"ref_doc"	TEXT,
	"memo"	TEXT,
	"is_posted"	INTEGER DEFAULT 1,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "account_journal_items" (
	"id"	INTEGER,
	"entry_id"	INTEGER,
	"account_id"	INTEGER,
	"partner_id"	INTEGER,
	"debit"	INTEGER DEFAULT 0,
	"credit"	INTEGER DEFAULT 0,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("account_id") REFERENCES "chart_of_accounts"("id"),
	FOREIGN KEY("entry_id") REFERENCES "account_journal_entries"("id"),
	FOREIGN KEY("partner_id") REFERENCES "partners"("id")
);
CREATE TABLE IF NOT EXISTS "action_requests" (
	"request_key"	TEXT,
	"actor_username"	TEXT NOT NULL,
	"action_name"	TEXT NOT NULL,
	"status"	TEXT NOT NULL DEFAULT 'pending',
	"destination"	TEXT,
	"message"	TEXT,
	"created_at"	TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY("request_key")
);
CREATE TABLE IF NOT EXISTS "audit_logs" (
	"id"	INTEGER,
	"actor_username"	TEXT,
	"action"	TEXT,
	"entity_name"	TEXT,
	"entity_id"	TEXT,
	"old_values"	TEXT,
	"new_values"	TEXT,
	"created_at"	TEXT DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "chart_of_accounts" (
	"id"	INTEGER,
	"code"	TEXT UNIQUE,
	"name"	TEXT,
	"type"	TEXT,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "crm_leads" (
	"id"	INTEGER,
	"lead_number"	TEXT UNIQUE,
	"partner_id"	INTEGER,
	"name"	TEXT,
	"expected_revenue"	INTEGER DEFAULT 0,
	"stage"	TEXT DEFAULT 'lead',
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("partner_id") REFERENCES "partners"("id")
);
CREATE TABLE IF NOT EXISTS "erp_receipt_lines" (
	"id"	INTEGER,
	"receipt_id"	INTEGER NOT NULL,
	"po_line_id"	INTEGER NOT NULL,
	"product_id"	INTEGER NOT NULL,
	"received_qty"	INTEGER NOT NULL,
	"accepted_qty"	INTEGER NOT NULL,
	"rejected_qty"	INTEGER NOT NULL,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "erp_receipts" (
	"id"	INTEGER,
	"receipt_number"	VARCHAR(50) NOT NULL UNIQUE,
	"po_id"	INTEGER NOT NULL,
	"location_id"	INTEGER NOT NULL,
	"status"	VARCHAR(20) NOT NULL DEFAULT 'done',
	"created_by"	INTEGER NOT NULL,
	"created_at"	TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "inventory_transfers" (
	"id"	INTEGER,
	"transfer_number"	TEXT NOT NULL UNIQUE,
	"product_id"	INTEGER NOT NULL,
	"from_location_id"	INTEGER NOT NULL,
	"to_location_id"	INTEGER NOT NULL,
	"quantity"	INTEGER NOT NULL CHECK("quantity" > 0),
	"status"	TEXT NOT NULL DEFAULT 'done',
	"created_by"	INTEGER,
	"created_at"	TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("created_by") REFERENCES "users"("id"),
	FOREIGN KEY("from_location_id") REFERENCES "locations"("id"),
	FOREIGN KEY("product_id") REFERENCES "products"("id"),
	FOREIGN KEY("to_location_id") REFERENCES "locations"("id")
);
CREATE TABLE IF NOT EXISTS "locations" (
	"id"	INTEGER,
	"code"	TEXT UNIQUE,
	"name"	TEXT,
	"city"	TEXT,
	"function"	TEXT,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "partners" (
	"id"	INTEGER,
	"code"	TEXT UNIQUE,
	"name"	TEXT,
	"partner_type"	TEXT,
	"city"	TEXT,
	"credit_limit"	INTEGER DEFAULT 0,
	"payment_terms"	TEXT DEFAULT 'NET 30',
	"goods"	TEXT,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "pos_order_lines" (
	"id"	INTEGER,
	"order_id"	INTEGER,
	"product_id"	INTEGER,
	"qty"	INTEGER,
	"unit_price"	INTEGER,
	"tax_amount"	INTEGER,
	"subtotal"	INTEGER,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("order_id") REFERENCES "pos_orders"("id"),
	FOREIGN KEY("product_id") REFERENCES "products"("id")
);
CREATE TABLE IF NOT EXISTS "pos_orders" (
	"id"	INTEGER,
	"order_number"	TEXT UNIQUE,
	"session_id"	INTEGER,
	"location_id"	INTEGER,
	"total_amount"	INTEGER,
	"tax_amount"	INTEGER,
	"grand_total"	INTEGER,
	"cash_tendered"	INTEGER,
	"change_amount"	INTEGER,
	"payment_method"	TEXT DEFAULT 'cash',
	"status"	TEXT DEFAULT 'paid',
	"created_at"	TEXT DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("location_id") REFERENCES "locations"("id"),
	FOREIGN KEY("session_id") REFERENCES "pos_sessions"("id")
);
CREATE TABLE IF NOT EXISTS "pos_sessions" (
	"id"	INTEGER,
	"session_number"	TEXT UNIQUE,
	"location_id"	INTEGER,
	"user_id"	INTEGER,
	"opening_cash"	INTEGER DEFAULT 200000,
	"closing_cash"	INTEGER,
	"expected_cash"	INTEGER DEFAULT 200000,
	"cash_variance"	INTEGER DEFAULT 0,
	"status"	TEXT DEFAULT 'opened',
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("location_id") REFERENCES "locations"("id"),
	FOREIGN KEY("user_id") REFERENCES "users"("id")
);
CREATE TABLE IF NOT EXISTS "product_categories" (
	"id"	INTEGER,
	"code"	TEXT UNIQUE,
	"name"	TEXT,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "products" (
	"id"	INTEGER,
	"sku"	TEXT UNIQUE,
	"name"	TEXT,
	"size"	TEXT,
	"flavor"	TEXT,
	"unit"	TEXT DEFAULT 'pcs',
	"sales_price"	INTEGER,
	"cost_price"	INTEGER,
	"default_vendor_id"	INTEGER,
	"category_id"	INTEGER,
	"barcode"	TEXT UNIQUE,
	"is_active"	INTEGER NOT NULL DEFAULT 1,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("category_id") REFERENCES "product_categories"("id"),
	FOREIGN KEY("default_vendor_id") REFERENCES "partners"("id")
);
CREATE TABLE IF NOT EXISTS "purchase_order_lines" (
	"id"	INTEGER,
	"po_id"	INTEGER,
	"product_id"	INTEGER,
	"ordered_qty"	INTEGER,
	"received_qty"	INTEGER DEFAULT 0,
	"accepted_qty"	INTEGER DEFAULT 0,
	"rejected_qty"	INTEGER DEFAULT 0,
	"billed_qty"	INTEGER DEFAULT 0,
	"unit_price"	INTEGER,
	"subtotal"	INTEGER,
	"tax_amount"	INTEGER,
	"total"	INTEGER,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("po_id") REFERENCES "purchase_orders"("id"),
	FOREIGN KEY("product_id") REFERENCES "products"("id")
);
CREATE TABLE IF NOT EXISTS "purchase_orders" (
	"id"	INTEGER,
	"po_number"	TEXT UNIQUE,
	"partner_id"	INTEGER,
	"location_id"	INTEGER,
	"order_date"	TEXT,
	"status"	TEXT DEFAULT 'confirmed',
	"subtotal"	INTEGER DEFAULT 90000,
	"tax_amount"	INTEGER DEFAULT 9900,
	"grand_total"	INTEGER DEFAULT 99900,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("location_id") REFERENCES "locations"("id"),
	FOREIGN KEY("partner_id") REFERENCES "partners"("id")
);
CREATE TABLE IF NOT EXISTS "return_documents" (
	"id"	INTEGER,
	"return_number"	VARCHAR(50) NOT NULL UNIQUE,
	"source_type"	VARCHAR(20) NOT NULL,
	"source_id"	INTEGER NOT NULL,
	"partner_id"	INTEGER NOT NULL,
	"location_id"	INTEGER NOT NULL,
	"status"	VARCHAR(20) NOT NULL DEFAULT 'posted',
	"created_by"	INTEGER NOT NULL,
	"created_at"	TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "return_lines" (
	"id"	INTEGER,
	"return_id"	INTEGER NOT NULL,
	"source_line_id"	INTEGER NOT NULL,
	"product_id"	INTEGER NOT NULL,
	"qty"	INTEGER NOT NULL,
	"condition"	VARCHAR(20) NOT NULL,
	"unit_price"	BIGINT NOT NULL,
	"subtotal"	BIGINT NOT NULL,
	"tax_amount"	BIGINT NOT NULL,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "roles" (
	"id"	INTEGER,
	"code"	TEXT UNIQUE,
	"name"	TEXT,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "sales_order_lines" (
	"id"	INTEGER,
	"order_id"	INTEGER,
	"product_id"	INTEGER,
	"ordered_qty"	INTEGER,
	"delivered_qty"	INTEGER DEFAULT 0,
	"invoiced_qty"	INTEGER DEFAULT 0,
	"unit_price"	INTEGER,
	"discount_percent"	REAL DEFAULT 0,
	"subtotal"	INTEGER,
	"tax_amount"	INTEGER,
	"total"	INTEGER,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("order_id") REFERENCES "sales_orders"("id"),
	FOREIGN KEY("product_id") REFERENCES "products"("id")
);
CREATE TABLE IF NOT EXISTS "sales_order_sources" (
	"order_id"	INTEGER,
	"quotation_id"	INTEGER,
	"lead_id"	INTEGER,
	PRIMARY KEY("order_id")
);
CREATE TABLE IF NOT EXISTS "sales_orders" (
	"id"	INTEGER,
	"order_number"	TEXT UNIQUE,
	"partner_id"	INTEGER,
	"location_id"	INTEGER,
	"order_date"	TEXT,
	"status"	TEXT DEFAULT 'confirmed',
	"subtotal"	INTEGER DEFAULT 32000,
	"discount_amount"	INTEGER DEFAULT 0,
	"tax_amount"	INTEGER DEFAULT 3520,
	"grand_total"	INTEGER DEFAULT 35520,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("location_id") REFERENCES "locations"("id"),
	FOREIGN KEY("partner_id") REFERENCES "partners"("id")
);
CREATE TABLE IF NOT EXISTS "sales_quotation_lines" (
	"id"	INTEGER,
	"quotation_id"	INTEGER NOT NULL,
	"product_id"	INTEGER NOT NULL,
	"ordered_qty"	INTEGER NOT NULL,
	"unit_price"	BIGINT NOT NULL,
	"discount_percent"	DECIMAL(5, 2) NOT NULL DEFAULT 0,
	"subtotal"	BIGINT NOT NULL,
	"tax_amount"	BIGINT NOT NULL,
	"total"	BIGINT NOT NULL,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "sales_quotations" (
	"id"	INTEGER,
	"quote_number"	VARCHAR(50) NOT NULL UNIQUE,
	"lead_id"	INTEGER,
	"partner_id"	INTEGER NOT NULL,
	"location_id"	INTEGER NOT NULL,
	"status"	VARCHAR(30) NOT NULL DEFAULT 'draft',
	"subtotal"	BIGINT NOT NULL DEFAULT 0,
	"discount_amount"	BIGINT NOT NULL DEFAULT 0,
	"tax_amount"	BIGINT NOT NULL DEFAULT 0,
	"grand_total"	BIGINT NOT NULL DEFAULT 0,
	"created_by"	INTEGER NOT NULL,
	"created_at"	TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	"valid_until"	DATE,
	PRIMARY KEY("id" AUTOINCREMENT)
);
CREATE TABLE IF NOT EXISTS "stock_quants" (
	"id"	INTEGER,
	"product_id"	INTEGER,
	"location_id"	INTEGER,
	"on_hand_qty"	INTEGER DEFAULT 0,
	"reserved_qty"	INTEGER DEFAULT 0,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("location_id") REFERENCES "locations"("id"),
	FOREIGN KEY("product_id") REFERENCES "products"("id")
);
CREATE TABLE IF NOT EXISTS "users" (
	"id"	INTEGER,
	"role_id"	INTEGER,
	"username"	TEXT UNIQUE,
	"full_name"	TEXT,
	"email"	TEXT UNIQUE,
	"password_hash"	TEXT,
	"is_active"	INTEGER DEFAULT 1,
	"created_at"	TEXT DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY("id" AUTOINCREMENT),
	FOREIGN KEY("role_id") REFERENCES "roles"("id")
);
CREATE TABLE IF NOT EXISTS "vendor_pricelist" (
	"id"	INTEGER,
	"vendor_id"	INTEGER NOT NULL,
	"product_id"	INTEGER NOT NULL,
	"unit_price"	BIGINT NOT NULL,
	"minimum_qty"	INTEGER NOT NULL DEFAULT 1,
	"currency"	VARCHAR(3) NOT NULL DEFAULT 'IDR',
	PRIMARY KEY("id" AUTOINCREMENT),
	UNIQUE("vendor_id","product_id")
);
INSERT INTO "account_invoices" VALUES (1,'INV/2026/00001','customer_invoice',2,'SALDO-AWAL-AR','2026-11-03','2026-12-03','posted',800000,88000,888000,0,888000);
INSERT INTO "account_invoices" VALUES (2,'BILL/2026/00001','vendor_bill',7,'SALDO-AWAL-AP','2026-11-08','2026-12-08','posted',500000,55000,555000,0,555000);
INSERT INTO "account_journal_entries" VALUES (1,'JRNL/2026/00001','2026-11-13','OPENING_BALANCE','Jurnal Saldo Awal PT RantauMart Riau',1);
INSERT INTO "account_journal_items" VALUES (1,1,4,NULL,9628900,0);
INSERT INTO "account_journal_items" VALUES (2,1,3,2,888000,0);
INSERT INTO "account_journal_items" VALUES (3,1,1,NULL,15000000,0);
INSERT INTO "account_journal_items" VALUES (4,1,2,NULL,200000,0);
INSERT INTO "account_journal_items" VALUES (5,1,8,7,0,555000);
INSERT INTO "account_journal_items" VALUES (6,1,10,NULL,0,25161900);
INSERT INTO "audit_logs" VALUES (1,'system','INISIALISASI_SISTEM','SISTEM','DATA_AWAL',NULL,'Database master RantauMart (15 SKU produk, stok fisik 1.500 pcs, dan saldo awal) berhasil diinisialisasi.','2026-11-13 12:16:44');
INSERT INTO "audit_logs" VALUES (2,'system','ACCESS_DENIED','pages','dashboard',NULL,'reason=authentication required; actor_role=guest; request_method=GET; request_uri=/','2026-11-14 13:54:50');
INSERT INTO "audit_logs" VALUES (3,'system','ACCESS_DENIED','pages','dashboard',NULL,'reason=authentication required; actor_role=guest; request_method=GET; request_uri=/','2026-11-14 13:59:27');
INSERT INTO "audit_logs" VALUES (4,'sales.putri','LOGIN','users','sales.putri',NULL,'Pengguna Putri Aulia berhasil login ke sistem.','2026-11-14 13:59:33');
INSERT INTO "audit_logs" VALUES (5,'owner.budi','LOGIN','users','owner.budi',NULL,'Pengguna Budi Haryanto berhasil login ke sistem.','2026-11-14 13:59:43');
INSERT INTO "audit_logs" VALUES (6,'owner.budi','RESET_BASELINE','system','baseline','previous_progress=cleared','Progress transaksi dikembalikan ke data awal.','2026-12-02 08:06:49');
INSERT INTO "chart_of_accounts" VALUES (1,'1010','Bank BCA / Mandiri','Asset');
INSERT INTO "chart_of_accounts" VALUES (2,'1020','Kas Kasir Toko (POS Cash Drawer)','Asset');
INSERT INTO "chart_of_accounts" VALUES (3,'1100','Piutang Usaha (Trade Receivables)','Asset');
INSERT INTO "chart_of_accounts" VALUES (4,'1130','Persediaan Barang Dagang (Stock Valuation)','Asset');
INSERT INTO "chart_of_accounts" VALUES (5,'1140','PPN Masukan (Input VAT)','Asset');
INSERT INTO "chart_of_accounts" VALUES (6,'1150','Penerimaan Barang Belum Ditagih (Interim Received)','Liability / clearing');
INSERT INTO "chart_of_accounts" VALUES (7,'1190','Kliring Penjualan Kasir POS','Asset / clearing');
INSERT INTO "chart_of_accounts" VALUES (8,'2010','Utang Usaha (Accounts Payable)','Liability');
INSERT INTO "chart_of_accounts" VALUES (9,'2030','PPN Keluaran (Output VAT)','Liability');
INSERT INTO "chart_of_accounts" VALUES (10,'3010','Modal Awal (Opening Equity)','Equity');
INSERT INTO "chart_of_accounts" VALUES (11,'4010','Pendapatan Penjualan B2B','Revenue');
INSERT INTO "chart_of_accounts" VALUES (12,'4020','Pendapatan Penjualan Kasir POS','Revenue');
INSERT INTO "chart_of_accounts" VALUES (13,'4030','Retur & Potongan Penjualan','Contra Revenue');
INSERT INTO "chart_of_accounts" VALUES (14,'5010','Beban Pokok Penjualan (COGS)','Expense');
INSERT INTO "chart_of_accounts" VALUES (15,'5110','Selisih Harga Beli (Purchase Price Variance)','Expense');
INSERT INTO "chart_of_accounts" VALUES (16,'5130','Selisih Lebih / Kurang Kas (Cash Over/Short)','Expense or income');
INSERT INTO "chart_of_accounts" VALUES (17,'5140','Penyesuaian & Kerusakan Stok','Expense');
INSERT INTO "crm_leads" VALUES (1,'LEAD-0001',1,'Pesanan Rutin Warung Kopi Pasar',88800,'lead');
INSERT INTO "locations" VALUES (1,'WH-PKU','Gudang Pusat Pekanbaru','Pekanbaru','Distribusi B2B & Penerimaan Vendor');
INSERT INTO "locations" VALUES (2,'STORE-PKU','Minimarket RantauMart Pekanbaru','Pekanbaru','Penjualan Kasir POS Toko Pekanbaru');
INSERT INTO "locations" VALUES (3,'STORE-DUM','Minimarket RantauMart Dumai','Dumai','Penjualan Kasir POS Toko Dumai');
INSERT INTO "partners" VALUES (1,'C001','Warung Kopi Pasar','customer','Pekanbaru',500000,'NET 14',NULL);
INSERT INTO "partners" VALUES (2,'C002','CV Kantin Tunas','customer','Pekanbaru',2000000,'NET 30',NULL);
INSERT INTO "partners" VALUES (3,'C003','TK Harapan Keluarga','customer','Siak',1000000,'NET 14',NULL);
INSERT INTO "partners" VALUES (4,'C004','Grosir Mitra Dumai','customer','Dumai',5000000,'NET 30',NULL);
INSERT INTO "partners" VALUES (5,'C005','Ibu Ratna Puspita','customer','Pekanbaru',0,'COD',NULL);
INSERT INTO "partners" VALUES (6,'C006','PT Sudut Ritel','customer','Padang',3000000,'NET 30',NULL);
INSERT INTO "partners" VALUES (7,'V01','PT Pangan Pilihan','vendor','Pekanbaru',0,'NET 30','Makanan kemasan & biskuit');
INSERT INTO "partners" VALUES (8,'V02','CV Tirta Susu','vendor','Medan',0,'NET 14','Minuman UHT dan air mineral');
INSERT INTO "partners" VALUES (9,'V03','UD Sembako Bersama','vendor','Pekanbaru',0,'NET 30','Beras, gula, minyak');
INSERT INTO "partners" VALUES (10,'V04','PT Rumah Bersih','vendor','Batam',0,'NET 14','Produk kebutuhan rumah tangga');
INSERT INTO "pos_sessions" VALUES (1,'POS-SESSION-0001',2,5,200000,NULL,200000,0,'opened');
INSERT INTO "product_categories" VALUES (1,'BEV','Minuman & Air');
INSERT INTO "product_categories" VALUES (2,'MILK','Susu UHT');
INSERT INTO "product_categories" VALUES (3,'SNK','Biskuit & Makanan Ringan');
INSERT INTO "product_categories" VALUES (4,'NOODLE','Mi Instan');
INSERT INTO "product_categories" VALUES (5,'COF','Kopi Kemasan');
INSERT INTO "product_categories" VALUES (6,'STAPLE','Sembako (Beras, Gula, Minyak)');
INSERT INTO "product_categories" VALUES (7,'HPC','Kebutuhan Rumah Tangga & Pembersih');
INSERT INTO "products" VALUES (1,'AIR-600','Air mineral Nusa','600 ml','Original','pcs',4000,2500,8,1,'8991001006001',1);
INSERT INTO "products" VALUES (2,'AIR-1500','Air mineral Nusa','1,5 L','Original','pcs',7500,5000,8,1,'8991001015002',1);
INSERT INTO "products" VALUES (3,'MIL-COK-200','Susu UHT Segar','200 ml','Cokelat','pcs',7000,4200,8,2,'8991002002001',1);
INSERT INTO "products" VALUES (4,'MIL-STR-200','Susu UHT Segar','200 ml','Stroberi','pcs',7000,4200,8,2,'8991002002002',1);
INSERT INTO "products" VALUES (5,'MIL-PLN-1L','Susu UHT Segar','1 L','Plain','pcs',25000,17500,8,2,'8991002010003',1);
INSERT INTO "products" VALUES (6,'BIS-COK-120','Biskuit Crispy','120 g','Cokelat','pcs',9500,6000,7,3,'8991003001201',1);
INSERT INTO "products" VALUES (7,'BIS-VAN-120','Biskuit Crispy','120 g','Vanila','pcs',9500,6000,7,3,'8991003001202',1);
INSERT INTO "products" VALUES (8,'MIE-GOR-80','Mi instan Hemat','80 g','Goreng','pcs',4200,2800,7,4,'8991004000801',1);
INSERT INTO "products" VALUES (9,'MIE-KUA-80','Mi instan Hemat','80 g','Kuah','pcs',4200,2800,7,4,'8991004000802',1);
INSERT INTO "products" VALUES (10,'KOP-SCH-20','Kopi instan sachet','20 g','Original','pcs',3500,1900,7,5,'8991005000201',1);
INSERT INTO "products" VALUES (11,'GUL-1KG','Gula kemasan','1 kg','Putih','pcs',18000,13000,9,6,'8991006001001',1);
INSERT INTO "products" VALUES (12,'BER-5KG','Beras premium','5 kg','Premium','pcs',76000,60000,9,6,'8991006005002',1);
INSERT INTO "products" VALUES (13,'MIN-1L','Minyak goreng','1 L','Botol','pcs',20000,14500,9,6,'8991006001003',1);
INSERT INTO "products" VALUES (14,'SAB-450','Sabun cair','450 ml','Antibakteri','pcs',22000,14000,10,7,'8991007004501',1);
INSERT INTO "products" VALUES (15,'DET-800','Detergen bubuk','800 g','Lemon','pcs',24000,15500,10,7,'8991007008002',1);
INSERT INTO "purchase_order_lines" VALUES (1,1,8,30,0,0,0,0,3000,90000,9900,99900);
INSERT INTO "purchase_orders" VALUES (1,'PO00007',7,1,'2026-11-13','confirmed',90000,9900,99900);
INSERT INTO "roles" VALUES (1,'sales','Sales & CRM');
INSERT INTO "roles" VALUES (2,'warehouse','Warehouse & Logistik');
INSERT INTO "roles" VALUES (3,'procurement','Procurement & Pembelian');
INSERT INTO "roles" VALUES (4,'finance','Finance & Akuntansi');
INSERT INTO "roles" VALUES (5,'cashier','Kasir POS & Toko');
INSERT INTO "roles" VALUES (6,'owner','Direktur Operasional / Manajemen');
INSERT INTO "sales_order_lines" VALUES (1,1,1,8,0,0,4000,0.0,32000,3520,35520);
INSERT INTO "sales_orders" VALUES (1,'S00007',1,1,'2026-11-13','confirmed',32000,0,3520,35520);
INSERT INTO "stock_quants" VALUES (1,1,1,80,8);
INSERT INTO "stock_quants" VALUES (2,1,2,40,0);
INSERT INTO "stock_quants" VALUES (3,1,3,20,0);
INSERT INTO "stock_quants" VALUES (4,2,1,50,0);
INSERT INTO "stock_quants" VALUES (5,2,2,30,0);
INSERT INTO "stock_quants" VALUES (6,2,3,20,0);
INSERT INTO "stock_quants" VALUES (7,3,1,50,0);
INSERT INTO "stock_quants" VALUES (8,3,2,24,0);
INSERT INTO "stock_quants" VALUES (9,3,3,12,0);
INSERT INTO "stock_quants" VALUES (10,4,1,50,0);
INSERT INTO "stock_quants" VALUES (11,4,2,24,0);
INSERT INTO "stock_quants" VALUES (12,4,3,12,0);
INSERT INTO "stock_quants" VALUES (13,5,1,20,0);
INSERT INTO "stock_quants" VALUES (14,5,2,10,0);
INSERT INTO "stock_quants" VALUES (15,5,3,8,0);
INSERT INTO "stock_quants" VALUES (16,6,1,50,0);
INSERT INTO "stock_quants" VALUES (17,6,2,25,0);
INSERT INTO "stock_quants" VALUES (18,6,3,10,0);
INSERT INTO "stock_quants" VALUES (19,7,1,50,0);
INSERT INTO "stock_quants" VALUES (20,7,2,25,0);
INSERT INTO "stock_quants" VALUES (21,7,3,10,0);
INSERT INTO "stock_quants" VALUES (22,8,1,120,0);
INSERT INTO "stock_quants" VALUES (23,8,2,60,0);
INSERT INTO "stock_quants" VALUES (24,8,3,40,0);
INSERT INTO "stock_quants" VALUES (25,9,1,120,0);
INSERT INTO "stock_quants" VALUES (26,9,2,50,0);
INSERT INTO "stock_quants" VALUES (27,9,3,30,0);
INSERT INTO "stock_quants" VALUES (28,10,1,100,0);
INSERT INTO "stock_quants" VALUES (29,10,2,80,0);
INSERT INTO "stock_quants" VALUES (30,10,3,40,0);
INSERT INTO "stock_quants" VALUES (31,11,1,30,0);
INSERT INTO "stock_quants" VALUES (32,11,2,20,0);
INSERT INTO "stock_quants" VALUES (33,11,3,10,0);
INSERT INTO "stock_quants" VALUES (34,12,1,15,0);
INSERT INTO "stock_quants" VALUES (35,12,2,10,0);
INSERT INTO "stock_quants" VALUES (36,12,3,5,0);
INSERT INTO "stock_quants" VALUES (37,13,1,30,0);
INSERT INTO "stock_quants" VALUES (38,13,2,20,0);
INSERT INTO "stock_quants" VALUES (39,13,3,10,0);
INSERT INTO "stock_quants" VALUES (40,14,1,20,0);
INSERT INTO "stock_quants" VALUES (41,14,2,15,0);
INSERT INTO "stock_quants" VALUES (42,14,3,10,0);
INSERT INTO "stock_quants" VALUES (43,15,1,20,0);
INSERT INTO "stock_quants" VALUES (44,15,2,15,0);
INSERT INTO "stock_quants" VALUES (45,15,3,10,0);
INSERT INTO "users" VALUES (1,1,'sales.putri','Putri Aulia','putri@rantaumart.co.id','$2y$10$Q9H5WmHxE220XH9Fyl6aM.uzzVX2LigskpDcPloeP2VexKItAX8nu',1,'2026-11-13 12:16:44');
INSERT INTO "users" VALUES (2,2,'wh.deni','Deni Pratama','deni@rantaumart.co.id','password123',1,'2026-11-13 12:16:44');
INSERT INTO "users" VALUES (3,3,'proc.mira','Mira Salsabila','mira@rantaumart.co.id','password123',1,'2026-11-13 12:16:44');
INSERT INTO "users" VALUES (4,4,'fin.arif','Arif Firmansyah','arif@rantaumart.co.id','password123',1,'2026-11-13 12:16:44');
INSERT INTO "users" VALUES (5,5,'pos.rani','Rani Oktaviani','rani@rantaumart.co.id','password123',1,'2026-11-13 12:16:44');
INSERT INTO "users" VALUES (6,6,'owner.budi','Budi Haryanto','budi@rantaumart.co.id','$2y$10$waN6fvj8r7fB9CyCEjaMs.0UQM2cy4QDQsOjlLErrQkDj1TRGduGe',1,'2026-11-13 12:16:44');
INSERT INTO "vendor_pricelist" VALUES (1,7,8,3000,1,'IDR');
INSERT INTO "vendor_pricelist" VALUES (2,7,6,6200,1,'IDR');
INSERT INTO "vendor_pricelist" VALUES (3,8,1,2500,1,'IDR');
INSERT INTO "vendor_pricelist" VALUES (4,8,3,4300,1,'IDR');
INSERT INTO "vendor_pricelist" VALUES (5,9,12,60500,1,'IDR');
INSERT INTO "vendor_pricelist" VALUES (6,9,11,13200,1,'IDR');
INSERT INTO "vendor_pricelist" VALUES (7,10,14,14400,1,'IDR');
COMMIT;
