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
| Diagram arsitektur dan alur pengguna | [02_DIAGRAM_ARSITEKTUR.md](docs/02_DIAGRAM_ARSITEKTUR/) |
| Diagram relasi data/database | [03_DIAGRAM_DATA](docs/03_DIAGRAM_DATA/01_rantaumart.db) |
| Decision Log | [04_DECISION_LOG](docs/04_DECISION_LOG/01_decision_log.md) |
| Evidence Testing Test Results T-01 sampai T-36 | [05_RESULTS_EVIDENCE_TESTING_T01-T36](docs/05_RESULTS_EVIDENCE_TESTING_T01-T36) |
| Defect Log | [06_DEFECT_LOG](docs/06_DEFECT_LOG/01_defect_log.md) |
| AI Disclosure | [07_AI_DISCLOSURE](docs/07_AI_DISCLOSURE/01_AI_disclosure.md) |
| Role Assignment Sheet, Team Agreement, Contribution Table, Git History | [01_member_contribution.pdf](docs/08_MEMBER_CONTRIBUTION/01_member_contribution.pdf) |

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

## Pemeriksaan aplikasi

Script pemeriksaan yang tersedia di folder aplikasi:

Script tersebut membantu memeriksa halaman dan skenario tertentu. Jangan menyimpulkan seluruh T-01 sampai T-36 lulus hanya dari keberadaan script. Catat hasil expected, actual, pass/fail, serta bukti setelah setiap pengujian benar-benar dijalankan.

## Database dan reset fixture

- Database aktif SQLite: database/rantaumart.db
- Inisialisasi/reset fixture: setup_database.bat
- Simpan salinan database sebelum menjalankan reset karena transaksi demo setelah fixture dibuat dapat terhapus.
- Untuk database MySQL/PostgreSQL, lihat [Panduan Database Terpisah](./ERP-Minimarket-Python/referensi/ERP-Minimarket--main/docs/PANDUAN_DATABASE_TERPISAH.md).

## Deployment
