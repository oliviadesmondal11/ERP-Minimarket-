# Diagram Arsitektur dan Data - RantauMart ERP

**Group 05 - Kelas 24SI3 - Studi kasus ERP Minimarket**

Dokumen ini memuat arsitektur website, halaman awal role, alur proses antar-modul, relasi entitas inti, aturan desain data, dan daftar akun akuntansi. Diagram menggunakan Mermaid dan dapat dirender langsung di GitHub.

## 1. Arsitektur sistem

~~~mermaid
flowchart LR
    staff["Pengguna aplikasi<br/>Sales, Gudang, Pengadaan, Finance, Kasir, Owner"]
    browser["Browser web"]
    phpServer["PHP local server / Apache<br/>Local: localhost:8000"]
    front["public/index.php<br/>front controller, route dan action"]
    session["Session login<br/>cek user aktif"]
    permission{"Izin role untuk halaman/aksi?"}
    denied["Tolak akses<br/>catat percobaan ke audit_logs"]
    business["Validasi aturan bisnis<br/>stok, status dokumen, jumlah"]
    transaction["Transaksi database<br/>commit jika berhasil<br/>rollback jika gagal"]
    shared["Komponen PHP<br/>Database.php, Helpers.php, Models"]
    views["views/*.php<br/>halaman dan formulir"]
    pdo["PDO"]
    sqlite[("SQLite<br/>database/rantaumart.db<br/>default")]
    mysql[("MySQL / MariaDB<br/>opsi konfigurasi")]
    pgsql[("PostgreSQL<br/>opsi konfigurasi")]
    seed["Setup dan fixture<br/>setup_database.bat<br/>outputs/*_schema_seed.sql"]

    staff --> browser --> phpServer --> front --> session --> permission
    permission -- "Tidak" --> denied
    permission -- "Ya" --> business --> transaction --> shared --> pdo
    front --> views --> browser
    pdo --> sqlite
    pdo -. "DB_CONNECTION=mysql" .-> mysql
    pdo -. "DB_CONNECTION=pgsql" .-> pgsql
    seed --> sqlite
    transaction -->|"audit aksi bisnis"| sqlite
~~~

Aplikasi memakai PHP dengan pola front controller melalui public/index.php. Database default adalah SQLite pada database/rantaumart.db. Pengaturan koneksi juga menyediakan pilihan MySQL/MariaDB dan PostgreSQL. Browser mengirim permintaan halaman atau aksi; server memeriksa sesi dan izin role sebelum memproses aturan bisnis. Aksi transaksi utama menggunakan transaksi database agar perubahan penting dapat di-commit atau di-rollback bersama.

## 2. Pengguna dan halaman awal

~~~mermaid
flowchart LR
    login["Login / Quick Login"]
    identity{"Akun terdaftar dan aktif?"}
    rejected["Login ditolak"]
    role{"Pilih halaman awal sesuai role"}
    sales["Sales<br/>CRM"]
    warehouse["Gudang<br/>Pengiriman"]
    procurement["Pengadaan<br/>Pembelian"]
    finance["Finance<br/>Keuangan"]
    cashier["Kasir<br/>POS"]
    owner["Owner<br/>Ringkasan"]

    login --> identity
    identity -- "Tidak" --> rejected
    identity -- "Ya" --> role
    role --> sales
    role --> warehouse
    role --> procurement
    role --> finance
    role --> cashier
    role --> owner
~~~

Izin halaman dan aksi dibatasi di sisi server. Halaman awal pada aplikasi mengikuti role: Sales ke CRM, Gudang ke Pengiriman, Pengadaan ke Pembelian, Finance ke Keuangan, Kasir ke POS, dan Owner ke Ringkasan. Akses yang ditolak dicatat pada audit log.

## 3. Peta modul dan alur antar-modul

### 3.1 Order to Cash - pelanggan B2B

~~~mermaid
flowchart LR
    lead["Sales: Lead / Opportunity"]
    quote["Sales: buat Quotation"]
    quoteCheck{"Validasi pelanggan,<br/>harga, diskon, stok"}
    so["Konfirmasi menjadi Sales Order"]
    reserve["Reservasi stok tersedia"]
    delivery["Gudang: siapkan pengiriman"]
    deliveryCheck{"Jumlah dan reservasi valid?"}
    shipped["Validasi kirim penuh/sebagian"]
    delivered["Delivered Qty tercatat"]
    invoice["Finance: invoice atas qty terkirim<br/>yang belum ditagih"]
    postInvoice["Posting invoice dan jurnal"]
    payment["Finance: catat pembayaran"]
    doneO2C["Piutang diperbarui"]

    lead --> quote --> quoteCheck
    quoteCheck -- "Tidak" --> quote
    quoteCheck -- "Ya" --> so --> reserve --> delivery --> deliveryCheck
    deliveryCheck -- "Tidak" --> delivery
    deliveryCheck -- "Ya" --> shipped --> delivered --> invoice --> postInvoice --> payment --> doneO2C
~~~

### 3.2 Procure to Pay - pemasok

~~~mermaid
flowchart LR
    need["Pengadaan: buat RFQ"]
    confirmPO["Konfirmasi Purchase Order"]
    vendor["Pemasok mengirim barang"]
    receive["Gudang: catat penerimaan"]
    qc{"Pemeriksaan QC"}
    accepted["Jumlah accepted dicatat"]
    rejected["Jumlah rejected dicatat<br/>dan ditindaklanjuti"]
    vendorBill["Finance: tagih qty accepted<br/>yang belum ditagih"]
    postBill["Posting tagihan dan jurnal"]
    payVendor["Finance: catat pembayaran"]
    doneP2P["Utang vendor diperbarui"]

    need --> confirmPO --> vendor --> receive --> qc
    qc --> accepted --> vendorBill --> postBill --> payVendor --> doneP2P
    qc --> rejected
~~~

Di aplikasi, RFQ dan Purchase Order disimpan pada entitas purchase_orders dengan status yang berbeda; RFQ bukan tabel transaksi terpisah. Penerimaan dan hasil QC dicatat di erp_receipts/erp_receipt_lines, lalu jumlah accepted menjadi dasar tagihan vendor.

### 3.3 POS - pelanggan toko

~~~mermaid
flowchart LR
    open["Kasir: buka sesi"]
    basket["Pilih produk dan jumlah"]
    checkStock{"Stok tersedia<br/>di lokasi toko?"}
    blocked["Checkout ditolak<br/>stok tidak cukup"]
    checkout["Checkout dan pembayaran"]
    receipt["Simpan order, baris item,<br/>perubahan stok dan jurnal"]
    print["Tampilkan / cetak struk"]
    count["Kasir: hitung kas dan tutup sesi"]
    variance{"Ada selisih kas?"}
    close["Sesi ditutup<br/>settlement diposting"]
    pending["Menunggu persetujuan Finance"]
    approve["Finance: tinjau dan setujui"]
    donePOS["Sesi selesai"]

    open --> basket --> checkStock
    checkStock -- "Tidak" --> blocked
    checkStock -- "Ya" --> checkout --> receipt --> print --> count --> variance
    variance -- "Tidak" --> close --> donePOS
    variance -- "Ya" --> pending --> approve --> close
~~~

### 3.4 Retur dan transfer persediaan

~~~mermaid
flowchart LR
    source["Pilih sumber transaksi<br/>struk POS atau Sales Order"]
    validateReturn["Validasi baris asal<br/>dan sisa qty yang dapat diretur"]
    inspect["Periksa kondisi barang"]
    condition{"Kondisi barang"}
    saleable["Layak jual"]
    damaged["Rusak"]
    restock["Tambah stok lokasi"]
    loss["Catat stock write-off"]
    refund["POS: refund<br/>B2B: credit note"]
    returnAudit["Catat retur dan jurnal<br/>di audit trail"]

    source --> validateReturn --> inspect --> condition
    condition -- "Layak jual" --> saleable --> restock --> refund --> returnAudit
    condition -- "Rusak" --> damaged --> loss --> refund --> returnAudit
~~~

Transfer internal dikelola dari modul Persediaan oleh Gudang. Sistem memeriksa stok sumber sebelum mengurangi jumlah dari lokasi asal dan menambahkannya ke lokasi tujuan.

## 4. Diagram data - entitas inti

Diagram berikut menggambarkan relasi bisnis inti. Sebagian tabel transaksi memakai foreign key SQLite; sejumlah tabel workflow yang ditambahkan oleh aplikasi menyimpan hubungan dokumen secara logis dan divalidasi oleh kode.

~~~mermaid
erDiagram
    ROLES {
        int id PK
        string code
        string name
    }
    USERS {
        int id PK
        int role_id FK
        string username
        string full_name
        bool is_active
    }
    LOCATIONS {
        int id PK
        string code
        string name
        string function
    }
    PARTNERS {
        int id PK
        string code
        string name
        string partner_type
        int credit_limit
    }
    PRODUCT_CATEGORIES {
        int id PK
        string code
        string name
    }
    PRODUCTS {
        int id PK
        string sku
        int category_id FK
        int default_vendor_id FK
        int sales_price
        int cost_price
    }
    VENDOR_PRICELIST {
        int id PK
        int vendor_id
        int product_id
        int unit_price
        int minimum_qty
    }
    STOCK_QUANTS {
        int id PK
        int product_id FK
        int location_id FK
        int on_hand_qty
        int reserved_qty
    }
    CRM_LEADS {
        int id PK
        string lead_number
        int partner_id FK
        string stage
    }
    SALES_QUOTATIONS {
        int id PK
        string quote_number
        int lead_id
        int partner_id
        int location_id
        string status
    }
    SALES_QUOTATION_LINES {
        int id PK
        int quotation_id
        int product_id
        int ordered_qty
        int unit_price
    }
    SALES_ORDERS {
        int id PK
        string order_number
        int partner_id FK
        int location_id FK
        string status
    }
    SALES_ORDER_SOURCES {
        int order_id PK
        int quotation_id
        int lead_id
    }
    SALES_ORDER_LINES {
        int id PK
        int order_id FK
        int product_id FK
        int ordered_qty
        int delivered_qty
        int invoiced_qty
    }
    PURCHASE_ORDERS {
        int id PK
        string po_number
        int partner_id FK
        int location_id FK
        string status
    }
    PURCHASE_ORDER_LINES {
        int id PK
        int po_id FK
        int product_id FK
        int ordered_qty
        int accepted_qty
        int billed_qty
    }
    ERP_RECEIPTS {
        int id PK
        string receipt_number
        int po_id
        int location_id
        string status
    }
    ERP_RECEIPT_LINES {
        int id PK
        int receipt_id
        int po_line_id
        int product_id
        int received_qty
        int accepted_qty
        int rejected_qty
    }
    POS_SESSIONS {
        int id PK
        string session_number
        int user_id FK
        int location_id FK
        int expected_cash
        string status
    }
    POS_ORDERS {
        int id PK
        string order_number
        int session_id FK
        int location_id FK
        int grand_total
        string payment_method
    }
    POS_ORDER_LINES {
        int id PK
        int order_id FK
        int product_id FK
        int qty
        int unit_price
    }
    ACCOUNT_INVOICES {
        int id PK
        string invoice_number
        string invoice_type
        int partner_id FK
        string reference_doc
        int amount_total
        int amount_residual
    }
    CHART_OF_ACCOUNTS {
        int id PK
        string code
        string name
        string type
    }
    ACCOUNT_JOURNAL_ENTRIES {
        int id PK
        string entry_number
        string ref_doc
        bool is_posted
    }
    ACCOUNT_JOURNAL_ITEMS {
        int id PK
        int entry_id FK
        int account_id FK
        int partner_id FK
        int debit
        int credit
    }
    RETURN_DOCUMENTS {
        int id PK
        string return_number
        string source_type
        int source_id
        int partner_id
        int location_id
        int created_by
        string status
    }
    RETURN_LINES {
        int id PK
        int return_id
        int source_line_id
        int product_id
        int qty
        string condition
    }
    AUDIT_LOGS {
        int id PK
        string actor_username
        string action
        string entity_name
        string entity_id
        datetime created_at
    }

    ROLES ||--o{ USERS : grants
    USERS ||--o{ POS_SESSIONS : opens
    LOCATIONS ||--o{ POS_SESSIONS : hosts
    LOCATIONS ||--o{ POS_ORDERS : records
    POS_SESSIONS ||--o{ POS_ORDERS : contains
    POS_ORDERS ||--|{ POS_ORDER_LINES : has
    PRODUCTS ||--o{ POS_ORDER_LINES : sold_as

    PRODUCT_CATEGORIES ||--o{ PRODUCTS : groups
    PARTNERS ||--o{ PRODUCTS : default_vendor
    PRODUCTS ||--o{ STOCK_QUANTS : stocked_as
    LOCATIONS ||--o{ STOCK_QUANTS : stores
    PARTNERS ||--o{ CRM_LEADS : associated_with
    PARTNERS ||--o{ SALES_QUOTATIONS : quoted_to
    LOCATIONS ||--o{ SALES_QUOTATIONS : ships_from
    CRM_LEADS o|--o{ SALES_QUOTATIONS : source_logical
    SALES_QUOTATIONS ||--|{ SALES_QUOTATION_LINES : has
    PRODUCTS ||--o{ SALES_QUOTATION_LINES : quoted_product
    PARTNERS ||--o{ SALES_ORDERS : orders
    LOCATIONS ||--o{ SALES_ORDERS : fulfilled_from
    SALES_ORDERS ||--|{ SALES_ORDER_LINES : has
    PRODUCTS ||--o{ SALES_ORDER_LINES : ordered_product
    SALES_ORDERS ||--o| SALES_ORDER_SOURCES : source_map
    SALES_QUOTATIONS o|--o| SALES_ORDER_SOURCES : converted_from

    PARTNERS ||--o{ PURCHASE_ORDERS : supplies
    LOCATIONS ||--o{ PURCHASE_ORDERS : received_at
    PURCHASE_ORDERS ||--|{ PURCHASE_ORDER_LINES : has
    PRODUCTS ||--o{ PURCHASE_ORDER_LINES : purchased_product
    PURCHASE_ORDERS ||--o{ ERP_RECEIPTS : receipt_logical
    ERP_RECEIPTS ||--|{ ERP_RECEIPT_LINES : has
    PURCHASE_ORDER_LINES ||--o{ ERP_RECEIPT_LINES : received_logical
    PARTNERS ||--o{ VENDOR_PRICELIST : vendor_logical
    PRODUCTS ||--o{ VENDOR_PRICELIST : priced_logical

    PARTNERS ||--o{ ACCOUNT_INVOICES : billed
    ACCOUNT_JOURNAL_ENTRIES ||--|{ ACCOUNT_JOURNAL_ITEMS : contains
    CHART_OF_ACCOUNTS ||--o{ ACCOUNT_JOURNAL_ITEMS : classifies
    PARTNERS o|--o{ ACCOUNT_JOURNAL_ITEMS : partner_optional

    PARTNERS ||--o{ RETURN_DOCUMENTS : return_partner_logical
    LOCATIONS ||--o{ RETURN_DOCUMENTS : return_location_logical
    RETURN_DOCUMENTS ||--|{ RETURN_LINES : contains
    PRODUCTS ||--o{ RETURN_LINES : returned_product
~~~

**Catatan relasi:** kolom FK yang ditandai sesuai constraint pada skema inti. Hubungan berlabel logical atau source_map menggambarkan relasi yang dirujuk aplikasi tetapi tidak semuanya dideklarasikan sebagai foreign key SQLite. RETURN_DOCUMENTS.source_id menunjuk transaksi POS atau Sales Order berdasarkan source_type; ACCOUNT_INVOICES.reference_doc dan AUDIT_LOGS.entity_id juga merupakan referensi dokumen generik. Tidak ada tabel delivery terpisah pada skema inti; kuantitas pengiriman dicatat pada sales_order_lines.

## 5. Aturan desain data

- Uang disimpan sebagai bilangan integer rupiah. Perhitungan pajak menggunakan tarif 11% pada alur transaksi yang tersedia.
- Persediaan disimpan per produk dan lokasi pada stock_quants. Available dihitung sebagai on_hand_qty dikurangi reserved_qty.
- Quotation menyimpan baris produk tersendiri. Saat dikonfirmasi, quotation menjadi Sales Order dan stok yang tersedia dicadangkan.
- Invoice pelanggan dibatasi pada kuantitas terkirim yang belum ditagih. Tagihan vendor mengikuti kuantitas penerimaan yang lolos QC dan belum ditagih.
- RFQ menggunakan purchase_orders dengan status RFQ; penerimaan/QC berada pada erp_receipts dan erp_receipt_lines.
- Jurnal terdiri dari header account_journal_entries dan baris account_journal_items yang mengacu ke chart_of_accounts.
- Audit log mencatat actor, waktu, aksi, entitas, referensi, serta rincian perubahan. Penolakan akses halaman/aksi juga dicatat.
- Aksi utama seperti konfirmasi quotation, pengiriman, penerimaan, checkout, dan retur menggunakan transaksi database agar kegagalan dapat membatalkan perubahan terkait.

## 6. Chart of accounts

Daftar berikut berasal dari chart_of_accounts pada database SQLite proyek.

| Kode | Akun | Kategori / pemakaian |
|---|---|---|
| 1010 | Bank | Asset |
| 1020 | POS Cash Drawer | Asset |
| 1100 | Trade Receivables | Asset |
| 1130 | Stock Valuation | Asset |
| 1140 | Input VAT | Asset |
| 1150 | Stock Interim Received | Liability / clearing |
| 1190 | POS Settlement Clearing | Asset / clearing |
| 2010 | Accounts Payable | Liability |
| 2030 | Output VAT | Liability |
| 3010 | Opening Equity | Equity |
| 4010 | B2B Sales Revenue | Revenue |
| 4020 | POS Sales Revenue | Revenue |
| 4030 | Sales Returns | Contra Revenue |
| 5010 | COGS | Expense |
| 5110 | Purchase Price Variance | Expense |
| 5130 | Cash Over / Short | Expense or income |
| 5140 | Stock Write-off | Expense |