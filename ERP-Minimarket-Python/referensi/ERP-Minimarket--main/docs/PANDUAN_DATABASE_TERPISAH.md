# Panduan Menghubungkan ERP PT RantauMart Riau ke Database Terpisah

Dokumen ini menjelaskan cara menghubungkan aplikasi web ERP **PT RantauMart Riau** ke database terpisah (MySQL/MariaDB via XAMPP, PostgreSQL, atau SQLite bawaan), serta panduan penggunaan sistem Login & Multi-User Staf.

---

## 1. Pilihan Database yang Didukung

Aplikasi ERP PT RantauMart Riau dirancang dengan arsitektur multi-driver PDO (Database.php), sehingga Anda dapat dengan mudah berpindah antar database hanya dengan mengubah konfigurasi di file .env.

| Pilihan Database | Port Default | Kapan Menggunakannya? |
| :--- | :---: | :--- |
| **MySQL / MariaDB** (XAMPP) | 3306 | Sangat direkomendasikan jika tim Anda terbiasa dengan XAMPP & phpMyAdmin. |
| **PostgreSQL** (pgAdmin / Standalone) | 5432 | Sesuai spesifikasi proyek baseline dengan integritas constraint penuh. |
| **SQLite** (Bawaan File) | - | Siap pakai langsung tanpa perlu menginstal atau menyalakan software database terpisah. |

---

## 2. Cara Menghubungkan ke MySQL (XAMPP)

Jika Anda ingin menggunakan database MySQL dari XAMPP:

### Langkah 1: Nyalakan MySQL di XAMPP Control Panel
1. Buka aplikasi **XAMPP Control Panel**.
2. Klik tombol **Start** pada baris **MySQL** (pastikan modul berwarna hijau dan port 3306 aktif).

### Langkah 2: Sesuaikan Konfigurasi di File .env
Buka file .env di root folder proyek, lalu ubah nilainya menjadi:
`ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=rantaumart_erp
DB_USER=root
DB_PASSWORD=
`
*(Biarkan DB_PASSWORD= kosong jika instalasi XAMPP standar Anda tidak menggunakan password).*

### Langkah 3: Jalankan Skrip Migrasi Otomatis
Cukup **klik dua kali** file:
`	ext
setup_database.bat
`
Atau jalankan melalui terminal Command Prompt / PowerShell:
`ash
php scripts/setup_database.php
`

Skrip ini akan secara otomatis:
1. Menghubungi server MySQL Anda.
2. Membuat database antaumart_erp jika belum ada (CREATE DATABASE IF NOT EXISTS).
3. Mengeksekusi seluruh skema tabel (database/schema_mysql.sql).
4. Memasukkan seluruh master data produk (15 SKU), kontak pelanggan/vendor, akun akuntansi, dan stok awal.
5. Memverifikasi 7 indikator baseline perusahaan (Stok 1.500 pcs, Nilai Stok Rp9.628.900, Kas Bank Rp15.000.000, dll.).

### Langkah 4: Buka Aplikasi
Jalankan un.bat dan buka browser di:
`	ext
http://localhost:8000
`
Di navbar kanan atas, Anda akan melihat indikator badge aktif: 🗄️ MYSQL.

---

## 3. Cara Menghubungkan ke PostgreSQL

Jika Anda menggunakan PostgreSQL (pgAdmin / DBeaver):

### Langkah 1: Buat Database Kosong
Buka pgAdmin atau psql, lalu buat database bernama antaumart_erp:
`sql
CREATE DATABASE rantaumart_erp;
`

### Langkah 2: Sesuaikan Konfigurasi di File .env
Buka file .env, lalu atur:
`ini
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_NAME=rantaumart_erp
DB_USER=postgres
DB_PASSWORD=password_postgres_anda
`

### Langkah 3: Jalankan Migrasi Data
Jalankan file batch:
`	ext
setup_database.bat
`
*(Atau eksekusi file outputs/01_rantau_mart_schema_seed.sql langsung melalui Query Tool di pgAdmin).*

---

## 4. Sistem Login & Manajemen Akun Staf

Aplikasi telah dilengkapi dengan sistem autentikasi multi-user lengkap yang membedakan hak akses dan mencatat setiap transaksi ke dalam Audit Log atas nama staf yang sedang aktif.

### A. Quick Login 1-Klik (Staf Resmi PT RantauMart Riau)
Di halaman login (http://localhost:8000/?page=login), Anda dapat langsung memilih dan masuk sebagai salah satu dari 6 staf resmi:

1. **Putri Aulia** (putri.aulia) — *Sales & CRM Specialist*
2. **Deni Pratama** (deni.pratama) — *Warehouse & Inventory Supervisor*
3. **Mira Salsabila** (mira.salsabila) — *Procurement & Purchasing Officer*
4. **Arif Firmansyah** (rif.firmansyah) — *Finance & Accounting Lead*
5. **Rani Oktaviani** (ani.oktaviani) — *Head Cashier & POS Operator*
6. **Budi Haryanto** (udi.haryanto) — *Operational Owner & General Manager*

Password default untuk seluruh akun staf di atas adalah:
`	ext
password123
`
*(Atau cukup klik tombol kartu nama staf untuk login instan 1-klik).*

### B. Pendaftaran Pengguna Baru (Sign-Up)
Untuk menambahkan staf baru:
1. Di halaman login, klik tombol **Daftar Akun Baru**.
2. Masukkan Nama Lengkap, Username, Email, Password, dan pilih Role jabatan (Sales, Gudang, Pembelian, Keuangan, Kasir, atau Owner).
3. Klik **Daftar Akun**. Akun langsung tersimpan ke database relasional dan siap digunakan untuk login.

### C. Menu Pengguna & Pergantian Akun (Switch Account)
- Di pojok kanan atas navbar aplikasi, tampil nama staf aktif beserta inisial dan badge perannya.
- Klik nama profil tersebut untuk membuka menu:
  - **Ganti Akun**: Membuka modal cepat untuk beralih ke staf lain.
  - **Keluar (Logout)**: Mengakhiri sesi kerja dan kembali ke halaman login.

### D. Pencatatan Audit Trail
Setiap tindakan operasional (membuat Sales Order, mengonfirmasi surat jalan Delivery, menerima barang Receipt, mencatat pembayaran Invoice, settlement kasir POS, dan retur) akan secara otomatis mencatat username staf aktif ke tabel udit_logs di database.

---

## 5. Fitur Reset Data Awal
Jika Anda ingin mengembalikan kondisi data transaksi minimarket ke posisi awal (1.500 pcs stok, Rp9.628.900 nilai persediaan):
- Klik tombol **↺ Reset Data Awal** di pojok kanan atas navbar, atau
- Jalankan kembali setup_database.bat.

---
*Dokumen resmi PT RantauMart Riau — Pekanbaru, Riau.*
