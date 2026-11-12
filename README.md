# ERP PT RantauMart Riau 🛒🏢

Aplikasi Web Enterprise Resource Planning (ERP) orisinal dan siap pakai untuk **PT RantauMart Riau** (Jaringan Minimarket Riau: Pekanbaru & Dumai), terinspirasi oleh alur kerja dan integritas data **ERP Odoo** (Sales/CRM, Procurement/Purchase, Inventory, Double-Entry Accounting, Point of Sale, dan Audit Log).

---

## 🚀 Fitur Utama & Modul Operasional

1. **Autentikasi Multi-User & Manajemen Staf:**
   - Halaman **Login** dengan fitur **Quick Login 1-Klik** untuk 6 staf resmi:
     - **Putri Aulia** (Sales & CRM Specialist)
     - **Deni Pratama** (Warehouse & Inventory Supervisor)
     - **Mira Salsabila** (Procurement & Purchasing Officer)
     - **Arif Firmansyah** (Finance & Accounting Lead)
     - **Rani Oktaviani** (Head Cashier & POS Operator)
     - **Budi Haryanto** (Operational Owner & General Manager)
   - Halaman **Sign-Up (Pendaftaran Akun Baru)** untuk registrasi staf baru.
   - Profil pengguna aktif di navbar atas dengan fitur **Ganti Akun** dan **Logout**.
   - Setiap transaksi dan aksi bisnis secara otomatis mencatat username staf aktif ke `audit_logs`.

2. **Dukungan Multi-Database (Database Terpisah & SQLite):**
   - Mendukung koneksi ke **MySQL / MariaDB (XAMPP)** pada port 3306.
   - Mendukung koneksi ke **PostgreSQL** pada port 5432.
   - Mendukung **SQLite** bawaan tanpa perlu install/menjalankan database tambahan.
   - Skrip migrasi dan seed otomatis 1-klik via setup_database.bat.
   - Indikator live status database di navbar (🗄️ SQLITE / 🗄️ MYSQL / 🗄️ PGSQL).

3. **Modul Operasional Lengkap:**
   - **Dashboard Kontrol Baseline:** Visualisasi KPI transaksi riil, 7 kontrol baseline, dan status neraca.
   - **Kontak & Relasi Bisnis:** Manajemen Customer (B2B, B2C, POS) dengan Credit Limit dan Vendor Rekanan.
   - **Katalog Produk & SKU:** 15 SKU aktif lengkap dengan HPP, harga jual, barcode, kategori, dan valuasi stok.
   - **CRM & Pipeline Prospek:** Alur Lead → Opportunity → Konversi ke Penawaran Penjualan.
   - **Penjualan (Sales Order):** Pembuatan Quotation, konfirmasi SO, alokasi reservasi stok otomatis.
   - **Pengiriman Barang (Delivery Order):** Validasi stok reservasi, pengiriman parsial/penuh, dan pencatatan Delivered Qty.
   - **Stok & Persediaan:** Matriks On Hand, Reserved, dan Available di WH-PKU, STORE-PKU, dan STORE-DUM. Fitur transfer internal antar lokasi.
   - **Pembelian (Purchase Order):** Siklus RFQ → PO resmi, perhitungan PPN 11% otomatis.
   - **Penerimaan Barang (Receipt QC):** Pemeriksaan kualitas barang masuk (Accepted Qty vs Rejected Qty).
   - **Invoicing & Akuntansi:** Penagihan Customer Invoice berbasis Delivered Qty, Vendor Bill berbasis Accepted Qty, pencatatan pembayaran parsial/lunas, dan Jurnal Umum seimbang (Debit = Kredit).
   - **Point of Sale (Kasir Minimarket):** Buka sesi kasir, keranjang belanja interaktif, barcode scanning, validasi stok kasir, cetak struk nota belanja.
   - **Penutupan Kasir & Settlement:** Rekonsiliasi kas riil (Cash Count) vs sistem, perhitungan selisih/variance, dan closing session.
   - **Retur Penjualan & Pembelian:** Pengembalian barang terikat ke nomor nota/dokumen asal dengan validasi kuantitas maksimum.

---

## 🛠️ Cara Menjalankan Aplikasi di Localhost

### Langkah Cepat (Siap Pakai Langsung)
1. **Jalankan Aplikasi:**
   Cukup **klik dua kali** file `run.bat` di folder proyek.
2. **Buka Browser:**
   Kunjungi URL:
   ```text
http://localhost:8000
```
3. **Login:**
   Pilih salah satu staf pada kartu Quick Login (misal: *Putri Aulia* atau *Budi Haryanto*), atau login dengan username & password password123.

---

## 🗄️ Cara Menghubungkan ke Database Terpisah (MySQL / PostgreSQL)

Panduan lengkap dan detail dapat dibaca di [docs/PANDUAN_DATABASE_TERPISAH.md](docs/PANDUAN_DATABASE_TERPISAH.md).

### Menghubungkan ke MySQL (XAMPP):
1. Buka **XAMPP Control Panel**, klik **Start** pada modul **MySQL**.
2. Buka file .env di root proyek, ubah:
   ```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=rantaumart_erp
DB_USER=root
DB_PASSWORD=
```
3. Klik dua kali file **setup_database.bat** (atau jalankan php scripts/setup_database.php). Database `rantaumart_erp` dan seluruh data awal akan dibuat otomatis.
4. Buka kembali http://localhost:8000. Indikator database di navbar akan berubah menjadi 🗄️ MYSQL.

---

## 🧪 Pemeriksaan Otomatis (Belum Menggantikan Uji Penerimaan PDF)

Script yang tersedia adalah pemeriksaan fixture dan render view. Script skenario mengubah data lewat SQL langsung, bukan menjalankan transaksi melalui route aplikasi, sehingga **belum membuktikan T-01–T-36 dan tidak boleh dianggap cakupan 100%**:
```bash
# Uji seluruh tampilan view dan kalkulasi baseline:
php tests/test_pages.php

# Uji skenario alur transaksi bisnis Odoo:
php tests/test_t_scenarios.php
```

Pemeriksaan baseline yang tertulis di bawah adalah target fixture, bukan hasil pengujian penerimaan lengkap. Paket tugas masih memerlukan test log expected/actual/evidence untuk T-01–T-36, test edge case melalui UI/API, dan verifikasi deployment publik:
- **7 Indikator Baseline:**
  - Total Stok On Hand: **1.500 pcs**
  - Total Valuasi Persediaan: **Rp 9.628.900**
  - Piutang Dagang (AR): **Rp 888.000**
  - Utang Dagang (AP): **Rp 555.000**
  - Saldo Bank Operasional: **Rp 15.000.000**
  - Kas Awal Kasir POS: **Rp 200.000**
  - Available AIR-600 di WH-PKU: **72 pcs**

---
*PT RantauMart Riau — Solusi ERP Minimarket Terpadu.*
