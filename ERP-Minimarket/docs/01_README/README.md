# RantauMart ERP Minimarket

Aplikasi web ERP simulasi untuk operasional minimarket PT RantauMart Riau. Sistem mencakup penjualan B2B, pembelian, persediaan, POS, retur, dan akuntansi.

## Menjalankan aplikasi di Windows

Website public: https://erpminimarkett-phi.vercel.app/login 

Aplikasi berada di folder ERP-Minimarket-Python di dalam folder proyek ini.

1. Pasang Python 3.11 atau 3.12 jika belum tersedia.
2. Buka folder ERP-Minimarket.
3. Klik dua kali run.bat.
4. Jika browser tidak terbuka otomatis, buka http://localhost:8000.
5. Untuk menghentikan aplikasi, tekan Ctrl+C pada jendela run.bat.

Alternatif melalui PowerShell: masuk ke folder ERP-Minimarket-Python, lalu jalankan python app.py.

Aplikasi memakai pustaka standar Python dan SQLite. PHP, Flask, Composer, dan instalasi paket tambahan tidak diperlukan.

## Akun uji

Pilih salah satu akun pada halaman login atau masukkan username berikut.

| Role | Username | Nama akun | Ruang kerja awal |
|---|---|---|---|
| Sales & CRM | sales.putri | Putri Aulia | CRM |
| Warehouse & Logistik | wh.deni | Deni Pratama | Pengiriman |
| Procurement & Pembelian | proc.mira | Mira Salsabila | Pembelian |
| Finance & Akuntansi | fin.arif | Arif Firmansyah | Keuangan |
| Kasir POS & Toko | pos.rani | Rani Oktaviani | POS |
| Owner / Manajemen | owner.budi | Budi Haryanto | Ringkasan Direksi |

Password contoh: password123. Mode demo bawaan menerima password apa pun untuk username yang terdaftar. Akun ini hanya untuk uji coba dengan data contoh, bukan untuk penggunaan perusahaan.

## Data contoh dan reset

Database awal berada di ERP-Minimarket-Python/database/rantaumart.db. Fixture pemulihan berada di ERP-Minimarket-Python/database/baseline.db.

Reset data hanya tersedia untuk akun Owner. Klik tombol Reset data di bagian atas halaman dan setujui konfirmasi. Reset mengembalikan database ke fixture awal dan menghapus transaksi demo yang dibuat sesudahnya.

Nilai baseline yang dapat diperiksa:

- Stok on hand: 1.500 pcs
- Valuasi persediaan: Rp9.628.900
- Piutang customer: Rp888.000
- Utang vendor: Rp555.000
- Saldo bank: Rp15.000.000
- Kas POS: Rp200.000
- Available AIR-600 di WH-PKU: 72 pcs

## Modul aplikasi

- CRM: lead dan opportunity
- Penjualan: quotation dan Sales Order
- Pengiriman: pengiriman penuh atau parsial dan backorder
- Pembelian: RFQ dan Purchase Order
- Penerimaan: penerimaan barang dan pemeriksaan QC
- Persediaan: stok per lokasi dan transfer internal
- Keuangan: invoice, pembayaran, jurnal, dan audit
- POS: sesi kasir, checkout, receipt, penutupan kas, dan retur

## Database dan penggunaan online

Aplikasi menggunakan SQLite lokal. Perubahan data tersimpan di database selama file database tetap tersedia. Refresh browser seharusnya tidak menghapus transaksi ketika server yang sama masih berjalan, tetapi uji refresh perlu dibuktikan dengan menjalankan aplikasi dan memeriksa record sebelum serta sesudah refresh.

File render.yaml menyiapkan deployment Render. URL publik belum tersedia. Konfigurasi gratis memakai penyimpanan sementara, sehingga transaksi dapat kembali ke data seed setelah layanan tidur, restart, atau deploy ulang. Gunakan hanya untuk demo dan jangan masukkan data pribadi atau data perusahaan sungguhan.