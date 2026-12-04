# Test Results T-01–T-36 — RantauMart ERP

**Group 05 · Kelas 24SI3 · Retail Minimarket**

Dokumen ini mencatat hasil pengujian dan bukti untuk aplikasi ERP RantauMart. Struktur dokumen mengikuti paket penyerahan: ringkasan, hasil per skenario, defect log, checklist evidence, dan panduan pengulangan uji.

## Ringkasan eksekusi

| Informasi | Catatan |
|---|---|
| Aplikasi | RantauMart ERP — Retail Minimarket |
| Cakupan | T-01–T-36 dalam skenario S-01–S-18 |
| Lingkungan/build | `Isi: lokal atau URL deployment, versi/commit, dan browser` |
| Tanggal pengujian | `Isi tanggal eksekusi sebenarnya` |
| Akun/role yang digunakan | Sales, Gudang, Pengadaan, Finance, Kasir, Direksi/Owner — catat akun untuk tiap test |
| Dataset | `Isi nama fixture/database dan kondisi reset yang digunakan` |
| Bukti visual | Screenshot tersedia untuk seluruh T-01–T-36 pada folder skenario masing-masing |
| PASS / FAIL / BLOCKED | `Rekap setelah hasil aktual dibandingkan dengan expected result tugas` |

> Status PASS/FAIL tidak disimpulkan hanya dari adanya screenshot. Isi kolom **Hasil aktual** setelah menjalankan aplikasi, bandingkan dengan kriteria resmi tiap skenario, lalu tetapkan status. Dengan begitu dokumen ini tidak mengklaim hasil yang belum diverifikasi.

## Hasil T-01–T-36

| T | Modul/cakupan | Expected result | Actual result | Status | Bukti | Tester |
|---|---|---|---|---|---|---|
| T-01 | Login, role, dan menu awal | Pengguna berhasil masuk dan hanya melihat menu yang sesuai hak akses role. | Isi setelah uji | Belum diverifikasi | [Home Menu (Modul)](S-01/T-01/01.%20Home%20Menu%20(Modul).png), [Home Menu](S-01/T-01/01.%20Home%20Menu.png), [User Role](S-01/T-01/02.%20User%20Role.png) | Isi nama |
| T-02 | Hak akses halaman/aksi | Akses yang tidak diizinkan ditolak dan alasan penolakan dapat ditinjau. | Isi setelah uji | Belum diverifikasi | [Evidence](S-01/T-02/01.%20Evidence.png) | Isi nama |
| T-03 | Data/master dan transaksi skenario S-02 | Data dan status transaksi sesuai kondisi yang ditetapkan skenario. | Isi setelah uji | Belum diverifikasi | [Evidence (3)](S-02/T-03/01.%20Evidence%20(3).png) | Isi nama |
| T-04 | Validasi skenario S-02 | Kondisi yang melanggar aturan bisnis ditolak tanpa perubahan data yang tidak sah. | Isi setelah uji | Belum diverifikasi | [Evidence](S-02/T-04/01.%20Evidence.png) | Isi nama |
| T-05 | Produk dan SKU | SKU serta kuantitas produk tampil sesuai master dan lokasi gudang. | Isi setelah uji | Belum diverifikasi | [SKU](S-03/T-05/01.%20SKU.png), [Warehouse Quantity](S-03/T-05/02.%20Warehouse%20Quantity.png) | Isi nama |
| T-06 | Validasi master produk | Perubahan/master produk mengikuti validasi dan tidak membuat data SKU tidak sah. | Isi setelah uji | Belum diverifikasi | [Evidence](S-03/T-06/01.%20Evidence.png) | Isi nama |
| T-07 | CRM: Lead dan Opportunity | Lead dapat ditinjau dan diproses ke tahap Opportunity sesuai alur. | Isi setelah uji | Belum diverifikasi | [Lead 0001](S-04/T-07/01.%20Lead%200001.png), [Opportunity](S-04/T-07/02.%20Oppoturnity.png) | Isi nama |
| T-08 | CRM dan dokumen penjualan | Dokumen yang dibuat dari CRM mempunyai relasi/jejak yang benar dan tidak mem-posting transaksi keuangan sebelum waktunya. | Isi setelah uji | Belum diverifikasi | [Evidence](S-04/T-08/01.%20Evidence.png) | Isi nama |
| T-09 | Quotation / Sales Order | Nilai pesanan, reservasi, status, dan riwayat sesuai transaksi yang dibuat. | Isi setelah uji | Belum diverifikasi | [Sales Order](S-05/T-09/01.%20Sales%20Order.png), [Total, Reservation, Log](S-05/T-09/02.%20Total,%20Reservation,%20Log.png) | Isi nama |
| T-10 | Persetujuan dan penguncian pesanan | Approval yang diwajibkan diproses oleh role berwenang; dokumen terkunci tidak berubah tanpa izin. | Isi setelah uji | Belum diverifikasi | [Evidence](S-05/T-10/01.%20Evidence.png) | Isi nama |
| T-11 | Delivery dan backorder | Kuantitas terkirim, sisa/backorder, stock move, dan saldo stok konsisten. | Isi setelah uji | Belum diverifikasi | [Delivery, Backorder](S-06/T-11/01.%20Delivery,%20Backorder.png), [Stockmove](S-06/T-11/02.%20Stockmove.png) | Isi nama |
| T-12 | Validasi stok tersedia | Pesanan yang melebihi stok tersedia ditolak; stok tidak menjadi negatif dan alasan penolakan tercatat. | Isi setelah uji | Belum diverifikasi | [Available](S-06/T-12/01.%20Available.png), [Denied Reason (Stock)](S-06/T-12/02.%20Denied%20Reason%20(Stock).png), [Denied Reason (Ordered)](S-06/T-12/03.%20Denied%20Reason%20(Ordered).png) | Isi nama |
| T-13 | Transfer antar lokasi | Transfer mengurangi stok lokasi asal dan menambah stok lokasi tujuan sesuai kuantitas. | Isi setelah uji | Belum diverifikasi | [Before Transfer](S-07/T-13/01.%20Before%20Transfer.png), [After Transfer](S-07/T-13/02.%20After%20Transfer.png) | Isi nama |
| T-14 | Validasi/hasil transfer | Saldo setelah proses sesuai dokumen transfer dan tidak terjadi pemindahan ganda. | Isi setelah uji | Belum diverifikasi | [Before Transfer](S-07/T-14/01.%20Before%20Transfer.png), [After Transfer](S-07/T-14/02.%20After%20Transfer.png) | Isi nama |
| T-15 | Penjualan/invoice | Dokumen penjualan terbentuk dengan nilai dan status yang sesuai transaksi. | Isi setelah uji | Belum diverifikasi | [Evidence](S-08/T-15/01.%20Evidence.png) | Isi nama |
| T-16 | Penguncian harga | Harga pada dokumen yang sudah terkunci tidak dapat diubah oleh pengguna yang tidak berwenang. | Isi setelah uji | Belum diverifikasi | [Harga tidak dapat diubah](S-08/T-16/01.%20Evidence%20(Harga%20tidak%20dapat%20diubah).png) | Isi nama |
| T-17 | Purchase, penerimaan, dan QC | Barang diterima/QC sesuai jumlah; stok dan jurnal mencerminkan unit yang diterima. | Isi setelah uji | Belum diverifikasi | [Stock Before](S-09/T-17/01.%20Stock%20Before.png), [QC](S-09/T-17/02.%20QC.png), [Receipt](S-09/T-17/03.%20Receipt.png), [Stock After](S-09/T-17/04.%20Stock%20After.png), [Journal](S-09/T-17/05.%20Journal.png) | Isi nama |
| T-18 | Validasi penerimaan | Penerimaan tervalidasi hanya sekali; status dokumen, stok, dan jurnal tetap konsisten. | Isi setelah uji | Belum diverifikasi | [Receipt](S-09/T-18/01.%20Receipt.png), [Stock](S-09/T-18/02.%20Stock.png), [Journal](S-09/T-18/03.%20Journal.png) | Isi nama |
| T-19 | Customer Invoice | Invoice pelanggan dan jurnal terbentuk sesuai kuantitas yang boleh ditagih dan nilai transaksi. | Isi setelah uji | Belum diverifikasi | [Invoice](S-10/T-19/01.%20Invoice.png), [Journal](S-10/T-19/02.%20Journal.png) | Isi nama |
| T-20 | Posting/validasi invoice | Posting mengikuti status dan aturan invoice; nilai buku besar tetap konsisten. | Isi setelah uji | Belum diverifikasi | [Invoice](S-10/T-20/01.%20Invoice.png), [Journal](S-10/T-20/02.%20Journal.png) | Isi nama |
| T-21 | Vendor Bill | Tagihan pemasok dan jurnal sesuai penerimaan yang dapat ditagih. | Isi setelah uji | Belum diverifikasi | [Bill](S-11/T-21/01.%20Bill.png), [Journal](S-11/T-21/02.%20Journal.png) | Isi nama |
| T-22 | Validasi vendor bill | Selisih tagihan terhadap penerimaan ditangani sesuai aturan; posting tidak mengubah saldo secara tidak sah. | Isi setelah uji | Belum diverifikasi | [Bill](S-11/T-22/01.%20Bill.png), [Journal](S-11/T-22/02.%20Journal.png) | Isi nama |
| T-23 | Rekonsiliasi | Pembayaran/referensi direkonsiliasi dengan dokumen yang benar dan jejak jurnal tersedia. | Isi setelah uji | Belum diverifikasi | [Reconciliation](S-12/T-23/01.%20Reconciliation.png), [Journal](S-12/T-23/02.%20Journal.png) | Isi nama |
| T-24 | Pembayaran parsial dan overpayment | Pembayaran parsial memperbarui residual dengan benar; kelebihan pembayaran ditolak atau ditangani sesuai aturan. | Isi setelah uji | Belum diverifikasi | [Partial](S-12/T-24/01.%20Partial.png), [Overpayment](S-12/T-24/02.%20Overpayment.png), [Journal](S-12/T-24/03.%20Journal.png) | Isi nama |
| T-25 | Proses skenario S-13 | Hasil proses dan perubahan data sesuai instruksi skenario; tidak ada duplikasi dokumen atau jurnal. | Isi setelah uji | Belum diverifikasi | [T-25](S-13/T-25/T-25.png) | Isi nama |
| T-26 | Validasi skenario S-13 | Aksi yang tidak valid ditolak atau diproses idempoten sesuai expected result skenario. | Isi setelah uji | Belum diverifikasi | [T-26](S-13/T-26/T-26.png) | Isi nama |
| T-27 | Proses skenario S-14 | Dokumen dan saldo setelah transaksi sesuai expected result skenario. | Isi setelah uji | Belum diverifikasi | [T-27](S-14/T-27/T-27.png) | Isi nama |
| T-28 | Kontrol skenario S-14 | Input/aksi yang melanggar aturan tidak mengubah saldo atau status secara keliru. | Isi setelah uji | Belum diverifikasi | [T-28](S-14/T-28/T-28.png) | Isi nama |
| T-29 | COGS, penerimaan/pembayaran, dan stok | Transaksi menimbulkan pergerakan stok dan pencatatan COGS/jurnal yang sesuai. | Isi setelah uji | Belum diverifikasi | [COGS journal](S-15/T-29/COGS%20journal.png), [Receipt and payment cash](S-15/T-29/Receipt%20and%20payment%20cash.png), [stock move](S-15/T-29/stock%20move.png) | Isi nama |
| T-30 | Validasi skenario S-15 | Pengulangan aksi tidak membuat stock move atau jurnal ganda bila proses sudah selesai. | Isi setelah uji | Belum diverifikasi | [T-30](S-15/T-30/T-30.png) | Isi nama |
| T-31 | Penutupan sesi kasir | Perhitungan kas, status penutupan, dan settlement journal sesuai hasil hitung. | Isi setelah uji | Belum diverifikasi | [Closing Control](S-16/T-31/Closing%20Control.png), [Settlement Journal](S-16/T-31/Settlement%20Journal.png) | Isi nama |
| T-32 | Kontrol penutupan kasir | Selisih/approval diproses oleh role yang berwenang dan tersimpan dalam audit trail. | Isi setelah uji | Belum diverifikasi | [T-32](S-16/T-32/T-32.png) | Isi nama |
| T-33 | Retur dan pembalikan stok | Retur merujuk transaksi asal; stok dan pembalikan tercatat sesuai kondisi barang. | Isi setelah uji | Belum diverifikasi | [Original Receipt](S-17/T-33/Original%20Recipt.png), [Stock Reversal](S-17/T-33/Stock%20Reversal.png), [T-33](S-17/T-33/T-33.png) | Isi nama |
| T-34 | Validasi retur | Kuantitas/status retur mengikuti transaksi asal; proses ulang tidak membuat pengembalian ganda. | Isi setelah uji | Belum diverifikasi | [T1-34](S-17/T-34/T1-34%20(1).png), [T2-34](S-17/T-34/T2-34.png) | Isi nama |
| T-35 | Dashboard dan dokumen terkait | KPI, opening ledger, dan tautan dokumen terkait konsisten dengan data yang diuji. | Isi setelah uji | Belum diverifikasi | [KPI](S-18/T-35/KPI.png), [Opening Ledger](S-18/T-35/Opening%20Ledger.png), [Related Docs](S-18/T-35/Related%20Docs.png) | Isi nama |
| T-36 | Audit, ledger, dan stock count | Riwayat audit, KPI/ledger, dan jumlah stok dapat ditelusuri dan konsisten. | Isi setelah uji | Belum diverifikasi | [Audit](S-18/T-36/Audit.png), [KPI Ledger](S-18/T-36/KPI%20Ledger.png), [StockCount](S-18/T-36/StockCount.png) | Isi nama |

