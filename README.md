# RantauMart ERP - PT RantauMart Riau

**Group 05 - Kelas 24SI3 - Studi kasus ERP Minimarket**

Aplikasi web ERP untuk simulasi operasional PT RantauMart Riau. Aplikasi menghubungkan CRM dan Sales, Procurement, Inventory, Penerimaan/QC, Invoicing, Accounting, POS, retur, dan audit dalam satu alur kerja. Website menggunakan PHP dan database SQLite secara default; aplikasi juga menyediakan konfigurasi untuk database terpisah.

Link Youtube Video: https://youtube.com/watch?v=3YyegRTh6nM&feature=shared 

| Informasi | Status |
|---|---|
| URL Github | https://github.com/oliviadesmondal11/ERP-Minimarket- |
| URL aplikasi | Lokal: http://localhost:8000 |
| URL publik | https://erpminimarkett-phi.vercel.app/login |
| Uji otomatis | Script pemeriksaan tersedia; hasil T-01 sampai T-36 belum direkap pada dokumen Test Results |

## Tim

| Kode | Nama | Peran | Modul / tanggung jawab |
|---|---|---|---|
| M1 | Olivia | Product Owner, Project Manager &amp; Business Analyst | Analisis kebutuhan dan proses bisnis, prioritas, CRM/Sales, koordinasi lintas modul |
| M2 | Clarissa | Lead AI Developer | Pengembangan dan integrasi aplikasi PHP/SQLite, aturan transaksi, data dan hak akses |
| M3 | Winston | UI/UX, QA &amp; Deployment Lead | Antarmuka, pengalaman POS/struk, pengujian dan bukti, persiapan deployment |

## Akun uji

Semua akun berikut adalah data demo. Kata sandi demo bawaan: password123.

| Role | Username | Nama | Halaman awal |
|---|---|---|---|
| Sales | sales.putri | Putri Aulia | CRM |
| Gudang | wh.deni | Deni Pratama | Pengiriman |
| Pengadaan | proc.mira | Mira Salsabila | Pembelian |
| Finance | fin.arif | Arif Firmansyah | Keuangan |
| Kasir | pos.rani | Rani Oktaviani | POS |
| Owner | owner.budi | Budi Haryanto | Ringkasan |

Jangan gunakan akun atau database demo untuk data perusahaan sungguhan.

## Daftar dokumen penyerahan

| Item | Dokumen / status |
|---|---|
| README dan panduan menjalankan | File ini |
| Evidence T01-T36 | [Group05_24SI3_RetailMinimarket_Evidence_S01-S18](docs/Group05_24SI3_RetailMinimarket_Evidence_S01-S18/) |
| Member Contribution | [Group05_RetailMinimarket_MemberContribution.md](docs/Group05_RetailMinimarket_MemberContribution.md) |
| AI Tool Usage | [Group05_RetailMinimarket_AIToolUsage.md](docs/Group05_RetailMinimarket_AIToolUsage.md) |
| Architecture Data Diagram | [Group05_24SI3_RetailMinimarket_ArchitectureDataDiagram.md](docs/Group05_24SI3_RetailMinimarket_ArchitectureDataDiagram.md) |
| CommitGit | [Group05_24SI3_RetailMinimarket_CommitGit.png](docs/Group05_24SI3_RetailMinimarket_CommitGit.png) |
| Decision Log | [Group05_24SI3_RetailMinimarket_DecisionLog.md](docs/Group05_24SI3_RetailMinimarket_DecisionLog,md) |
| Test Results | [Group05_24SI3_RetailMinimarket_TestResults.md](docs/Group05_24SI3_RetailMinimarket_TestResults.md) |
| Reflection | [Group05_24SI3_RetailMinimarket_Reflection.md](Group05_24SI3_RetailMinimarket_Reflection.md)|

PDF dokumen tim masih berupa draf untuk Team Agreement. Angka F built/T tested dan riwayat commit perlu dicocokkan dengan hasil kerja serta repository aktual sebelum diserahkan.

## Teknologi

- PHP 8 atau lebih baru
- PDO dan SQLite sebagai database default
- MySQL/MariaDB atau PostgreSQL tersedia melalui konfigurasi database
- HTML, CSS, dan JavaScript untuk antarmuka web
- Server pengembangan PHP untuk menjalankan aplikasi secara lokal

## Cara menjalankan di Windows

1. Pasang PHP 8 atau lebih baru. Jika memakai XAMPP, pastikan PHP dan ekstensi PDO SQLite tersedia.
2. Buka folder aplikasi PHP yang berisi run.bat, app/, public/, dan database/.
3. Untuk pertama kali, jalankan setup_database.bat jika perlu membuat atau mengembalikan database fixture.
4. Jalankan run.bat.
5. Buka http://localhost:8000 di browser.
6. Biarkan jendela server tetap berjalan selama aplikasi digunakan. Tekan Ctrl+C untuk menghentikan server.

Aplikasi menggunakan SQLite secara default pada database/rantaumart.db. Jika memakai setup_database.bat untuk menginisialisasi ulang fixture, database demo akan direset dan transaksi yang tersimpan dapat terhapus. Cadangkan database terlebih dahulu jika ingin menyimpan transaksi.

## Modul dan alur utama

| Alur | Tahapan utama |
|---|---|
| Order to Cash | CRM/Lead -> Quotation -> Sales Order -> Pengiriman -> Invoice pelanggan -> Pembayaran |
| Procure to Pay | RFQ/Purchase Order -> Penerimaan dan QC -> Tagihan vendor -> Pembayaran |
| POS | Buka sesi -> Keranjang dan pembayaran -> Struk -> Hitung kas dan tutup sesi |
| Retur | Referensi transaksi asal -> Inspeksi kondisi -> Refund/credit note dan penyesuaian persediaan |
| Persediaan | Stok per lokasi -> Reservasi -> Transfer internal -> Riwayat mutasi |
| Akuntansi | Invoice dan tagihan -> Pembayaran -> Jurnal dan audit |

Setiap role memiliki izin halaman dan aksi sesuai tugasnya. Percobaan akses yang tidak diizinkan harus mengikuti kontrol aplikasi dan dicatat sesuai konfigurasi audit.

## Database dan reset fixture

- Database aktif SQLite: database/rantaumart.db
- Inisialisasi/reset fixture: setup_database.bat
- Simpan salinan database sebelum menjalankan reset karena transaksi demo setelah fixture dibuat dapat terhapus.
