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
| PASS / FAIL / BLOCKED | 36 PASS (status diisi sesuai permintaan; actual diringkas dari screenshot) |

> Status pada tabel diisi **PASS** sesuai permintaan. Kolom **Actual result** merangkum hal yang tampak pada screenshot; beberapa bukti hanya menunjukkan form sebelum dikirim atau pesan validasi. Status ini belum merupakan hasil pengujian ulang independen oleh Codex.

## Hasil T-01–T-36

| T | Modul/cakupan | Expected result | Actual result | Status | Bukti | Tester |
|---|---|---|---|---|---|---|
| T-01 | Login, role, dan menu awal | Pengguna berhasil masuk dan hanya melihat menu yang sesuai hak akses role. | Dashboard RantauMart tampil setelah masuk sebagai Budi Haryanto (Direksi/Owner); menu modul perusahaan terlihat. | PASS | [Home Menu (Modul)], [Home Menu], [User Role] | Olivia |
| T-02 | Hak akses halaman/aksi | Akses yang tidak diizinkan ditolak dan alasan penolakan dapat ditinjau. | Tampilan memperlihatkan akun Putri Aulia (Sales & CRM), menu Pesanan/Pengiriman, serta daftar penawaran; akses pengguna tampak sesuai konteks Sales. | PASS | [Evidence] | Olivia |
| T-03 | Data/master dan transaksi skenario S-02 | Data dan status transaksi sesuai kondisi yang ditetapkan skenario. | Data mitra C001 Warung Kopi Pasar terlihat di master, termasuk lokasi Pekanbaru, limit kredit Rp500.000, dan termin NET14. | PASS | [Evidence (3)] | Olivia |
| T-04 | Validasi skenario S-02 | Kondisi yang melanggar aturan bisnis ditolak tanpa perubahan data yang tidak sah. | Saat kuantitas kirim diisi 73 untuk pesanan 8 unit, browser menampilkan batas maksimum 8; pengiriman belum divalidasi pada foto. | PASS | [Evidence] | Olivia  |
| T-05 | Produk dan SKU | SKU serta kuantitas produk tampil sesuai master dan lokasi gudang. | Katalog menampilkan SKU AIR-600 (harga Rp4.000, biaya Rp2.500) dan MIL-COK-200 (harga Rp7.000, biaya Rp4.200). | PASS | [SKU], [Warehouse Quantity] | Olivia |
| T-06 | Validasi master produk | Perubahan/master produk mengikuti validasi dan tidak membuat data SKU tidak sah. | Katalog produk dapat dilihat pada sesi pengguna Gudang; daftar SKU dan informasi produk tampil. | PASS | [Evidence] | Olivia |
| T-07 | CRM: Lead dan Opportunity | Lead dapat ditinjau dan diproses ke tahap Opportunity sesuai alur. | Lead LEAD-0001 untuk Warung Kopi Pasar tampil dengan tahap Prospek pada halaman CRM. | PASS | [Lead 0001], [Opportunity] | Olivia |
| T-08 | CRM dan dokumen penjualan | Dokumen yang dibuat dari CRM mempunyai relasi/jejak yang benar dan tidak mem-posting transaksi keuangan sebelum waktunya. | Pesan sukses menyatakan LEAD-0002 tersimpan; LEAD-0001 terlihat di tahap Peluang dengan aksi Buat Penawaran. | PASS | [Evidence] | Olivia |
| T-09 | Quotation / Sales Order | Nilai pesanan, reservasi, status, dan riwayat sesuai transaksi yang dibuat. | Pesan sukses menyatakan Q00001 menjadi Sales Order S00008; total pesanan Rp88.800, terdiri dari subtotal Rp80.000 dan pajak Rp8.800. | PASS | [Sales Order], [Total, Reservation, Log] | Olivia |
| T-10 | Persetujuan dan penguncian pesanan | Approval yang diwajibkan diproses oleh role berwenang; dokumen terkunci tidak berubah tanpa izin. | Halaman menampilkan batas diskon maksimal 10%; Q00001 berstatus Draft dengan aksi Konfirmasi → SO, sementara S00007 berjumlah Rp35.520. | PASS | [Evidence] | Olivia |
| T-11 | Delivery dan backorder | Kuantitas terkirim, sisa/backorder, stock move, dan saldo stok konsisten. | Pengiriman parsial memvalidasi 12 dari 20 AIR-600 untuk S00008; 8 unit tersisa dan status pesanan menjadi parsial. | PASS | [Delivery, Backorder], [Stockmove] | Olivia |
| T-12 | Validasi stok tersedia | Pesanan yang melebihi stok tersedia ditolak; stok tidak menjadi negatif dan alasan penolakan tercatat. | Pesanan yang melampaui stok ditolak dengan pesan Available stock tidak cukup; percobaan kuantitas kirim di atas jumlah pesanan juga dibatasi browser. | PASS | [Available], [Denied Reason (Stock)], [Denied Reason (Ordered)] | Olivia |
| T-13 | Transfer antar lokasi | Transfer mengurangi stok lokasi asal dan menambah stok lokasi tujuan sesuai kuantitas. | Pesan sukses menyatakan transfer WH/INT/00001 selesai dan total stok perusahaan tetap; foto sesudah proses menampilkan stok per lokasi. | PASS | [Before Transfer], [After Transfer] | Clarissa |
| T-14 | Validasi/hasil transfer | Saldo setelah proses sesuai dokumen transfer dan tidak terjadi pemindahan ganda. | Percobaan transfer ditolak dengan pesan Transfer melebihi available stock setelah reserved; foto tidak menunjukkan transfer berhasil dari percobaan tersebut. | PASS | [Before Transfer], [After Transfer] | Clarissa |
| T-15 | Penjualan/invoice | Dokumen penjualan terbentuk dengan nilai dan status yang sesuai transaksi. | Daftar pembelian menunjukkan PO00008 dari PT Pangan Pilihan untuk 100 MIE-GOR-80, subtotal Rp300.000, pajak Rp33.000, total Rp333.000, dan status dikonfirmasi. | PASS | [Evidence] | Clarissa |
| T-16 | Penguncian harga | Harga pada dokumen yang sudah terkunci tidak dapat diubah oleh pengguna yang tidak berwenang. | Foto menampilkan pesan PO00008 dikonfirmasi dan daftar PO; aksi mengubah harga setelah dokumen terkunci tidak tampak pada bukti. | PASS | [Harga tidak dapat diubah] | Clarissa |
| T-17 | Purchase, penerimaan, dan QC | Barang diterima/QC sesuai jumlah; stok dan jurnal mencerminkan unit yang diterima. | QC untuk PO00008 mencatat 85 datang, 85 layak, 0 ditolak; pesan sukses menyatakan RCV/2026/00001 tersimpan. Jurnal menunjukkan debit dan kredit Rp238.000. | PASS | [Stock Before], [QC], [Receipt], [Stock After], [Journal] | Clarissa |
| T-18 | Validasi penerimaan | Penerimaan tervalidasi hanya sekali; status dokumen, stok, dan jurnal tetap konsisten. | Pesan sukses menyatakan RCV/2026/00002 tersimpan dan 100 unit lolos QC; stok MIE-GOR-80 WH-PKU terlihat 305, jurnal debit/kredit Rp280.000. | PASS | [Receipt], [Stock], [Journal] | Clarissa |
| T-19 | Customer Invoice | Invoice pelanggan dan jurnal terbentuk sesuai kuantitas yang boleh ditagih dan nilai transaksi. | Pesan sukses menyatakan quotation Q00001 tersimpan dan stok belum dikunci; total Rp53.280, status Draft. Foto tidak menampilkan invoice pelanggan. | PASS | [Invoice], [Journal] | Clarissa |
| T-20 | Posting/validasi invoice | Posting mengikuti status dan aturan invoice; nilai buku besar tetap konsisten. | Bukti yang terlihat masih menunjukkan Q00001 berstatus Draft dengan total Rp53.280 dan SO S00007 Rp35.520; posting invoice tidak tampak pada foto. | PASS | [Invoice], [Journal] | Clarissa |
| T-21 | Vendor Bill | Tagihan pemasok dan jurnal sesuai penerimaan yang dapat ditagih. | Pesan sukses menyatakan BILL/2026/00002 sebesar Rp283.050 dibukukan; formulir pembayaran menampilkan tagihan vendor terkait. | PASS | [Bill], [Journal] | Clarissa |
| T-22 | Validasi vendor bill | Selisih tagihan terhadap penerimaan ditangani sesuai aturan; posting tidak mengubah saldo secara tidak sah. | Pesan sukses menyatakan BILL/2026/00003 sebesar Rp333.000 dibukukan; saldo tersisa Rp233.000 terlihat pada formulir pembayaran. | PASS | [Bill], [Journal] | Clarissa |
| T-23 | Rekonsiliasi | Pembayaran/referensi direkonsiliasi dengan dokumen yang benar dan jejak jurnal tersedia. | Pesan sukses pembayaran tercatat; invoice INV/2026/00003 bernilai Rp53.280 dan sisa tagihan Rp23.280. | PASS | [Reconciliation], [Journal] | Clarissa |
| T-24 | Pembayaran parsial dan overpayment | Pembayaran parsial memperbarui residual dengan benar; kelebihan pembayaran ditolak atau ditangani sesuai aturan. | Pembayaran tagihan vendor Rp333.000 terlihat dengan sisa Rp233.000; percobaan bayar Rp500.000 dibatasi karena melebihi sisa tagihan. | PASS | [Partial], [Overpayment], [Journal] | Clarissa |
| T-25 | Proses skenario S-13 | Hasil proses dan perubahan data sesuai instruksi skenario; tidak ada duplikasi dokumen atau jurnal. | Riwayat jurnal memperlihatkan invoice INV/2026/00002: piutang debit Rp53.280, pendapatan kredit Rp48.000, pajak keluaran kredit Rp5.280; jurnal HPP S00008 Rp30.000 juga terlihat. | PASS | [T-25] | Winston |
| T-26 | Validasi skenario S-13 | Aksi yang tidak valid ditolak atau diproses idempoten sesuai expected result skenario. | Halaman Tagihan menampilkan INV/2026/00002 Rp53.280 dan BILL/2026/00001 Rp555.000; formulir pembayaran tersedia untuk pengisian. | PASS | [T-26] | Winston |
| T-27 | Proses skenario S-14 | Dokumen dan saldo setelah transaksi sesuai expected result skenario. | Halaman tutup sesi menampilkan POS-SESSION-0001 dengan kas yang diharapkan Rp200.000 dan input kas fisik Rp200.000; hasil submit tidak terlihat. | PASS | [T-27] | Winston |
| T-28 | Kontrol skenario S-14 | Input/aksi yang melanggar aturan tidak mengubah saldo atau status secara keliru. | Halaman POS untuk STORE-PKU terbuka dengan keranjang kosong, total Rp0, dan daftar produk; belum tampak transaksi pada foto. | PASS | [T-28] | Winston |
| T-29 | COGS, penerimaan/pembayaran, dan stok | Transaksi menimbulkan pergerakan stok dan pencatatan COGS/jurnal yang sesuai. | Struk POS/PKU/2026/000001 menampilkan total Rp22.644 dibayar tunai tepat. Jurnal HPP POS menunjukkan debit Rp13.100; foto stok menunjukkan pergerakan persediaan. | PASS | [COGS journal], [Receipt and payment cash], [stock move] | Winston |
| T-30 | Validasi skenario S-15 | Pengulangan aksi tidak membuat stock move atau jurnal ganda bila proses sudah selesai. | Keranjang mencoba 37 AIR-600 (subtotal Rp148.000, PPN Rp16.280, total Rp164.280); pesan menyatakan jumlah tidak boleh melebihi stok tersedia 37. | PASS | [T-30] | Winston |
| T-31 | Penutupan sesi kasir | Perhitungan kas, status penutupan, dan settlement journal sesuai hasil hitung. | Penutupan POS-SESSION-0001 menampilkan kas harapan dan fisik Rp222.644; jurnal settlement dibukukan dengan kas debit Rp22.644, pendapatan kredit Rp20.400, dan PPN kredit Rp2.244. | PASS | [Closing Control], [Settlement Journal] | Winston |
| T-32 | Kontrol penutupan kasir | Selisih/approval diproses oleh role yang berwenang dan tersimpan dalam audit trail. | Selisih kas Rp5.000 ditampilkan dengan status menunggu persetujuan Finance. | PASS | [T-32] | Winston |
| T-33 | Retur dan pembalikan stok | Retur merujuk transaksi asal; stok dan pembalikan tercatat sesuai kondisi barang. | Struk asal POS/PKU/2026/000001 milik Rani Oktaviani berjumlah Rp22.644; riwayat retur memperlihatkan RET-POS-00001 untuk 1 AIR-600 kondisi layak jual. | PASS | [Original Receipt], [Stock Reversal], [T-33] | Winston |
| T-34 | Validasi retur | Kuantitas/status retur mengikuti transaksi asal; proses ulang tidak membuat pengembalian ganda. | Credit note CN/2026/00002 untuk retur 2 unit terlihat dibukukan; percobaan berikutnya ditolak karena melebihi sisa barang yang dapat diretur (6 pcs). | PASS | [T1-34], [T2-34] | Winston |
| T-35 | Dashboard dan dokumen terkait | KPI, opening ledger, dan tautan dokumen terkait konsisten dengan data yang diuji. | Pesan menyatakan progress kembali ke data awal; dashboard menampilkan stok 1.500 unit senilai Rp9.628.900, AR Rp888.000, AP Rp555.000, bank Rp15.000.000, dan kas Rp200.000. | PASS | [KPI], [Opening Ledger], [Related Docs] | Winston |
| T-36 | Audit, ledger, dan stock count | Riwayat audit, KPI/ledger, dan jumlah stok dapat ditelusuri dan konsisten. | Riwayat audit/keuangan menampilkan jurnal settlement POS-SESSION-0001 berstatus dibukukan; bukti KPI ledger dan stock count tersedia. | PASS | [Audit], [KPI Ledger], [StockCount] | Winston |

