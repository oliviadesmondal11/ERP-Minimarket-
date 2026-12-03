# Defect Log — ERP Minimarket (PHP + SQLite)

| ID | Masalah yang dilaporkan | Dampak | Status |
| --- | --- | --- | --- |
| D-01 | PHP/SQLite gagal karena kolom is_active tidak ditemukan | Halaman berhenti dengan fatal error | Perlu perbaikan skema dan verifikasi |
| D-02 | Konfirmasi quotation gagal | Quotation tidak menjadi Sales Order | Perlu reproduksi |
| D-03 | Halaman Pengiriman diblokir | Gudang tidak dapat memproses pengiriman | Perlu cek role dan izin |
| D-04 | Struk POS tidak dapat dicetak | Pelanggan tidak mendapat bukti transaksi | Perlu verifikasi alur cetak |
| D-05 | Retur tidak dapat diproses dari struk | Pengembalian POS tertahan | Perlu verifikasi hubungan struk-retur |
| D-06 | Fitur Finance terblokir | Invoice, pembayaran, atau approval tertunda | Perlu cek role dan izin |
| D-07 | Reset progress tidak bekerja | Data demo lama tidak kembali ke kondisi awal | Perlu verifikasi file database aktif dan fixture |

## Rincian defect

### D-01 — Kolom is_active tidak ditemukan

- **Laporan:** Fatal error PDOException: SQLite menampilkan no such column: is_active saat halaman membaca data.
- **Dampak:** halaman terkait berhenti dan tidak dapat digunakan.
- **Perbaikan yang diperlukan:** samakan struktur database SQLite dengan query aplikasi. Periksa tabel yang menggunakan is_active, lalu jalankan migrasi atau setup database yang menambahkan kolom tersebut. Jangan hanya mengganti nama file database atau membuat kolom secara manual tanpa mencadangkan data terlebih dahulu.
- **Status:** **Open — perlu verifikasi.**
- **Bukti yang dibutuhkan:** pesan error terbaru, tabel/kolom hasil pemeriksaan, serta bukti halaman terbuka setelah skema diperbarui.

### D-02 — Konfirmasi quotation gagal

- **Laporan:** aplikasi menampilkan pesan bahwa konfirmasi quotation gagal dan perubahan dibatalkan.
- **Dampak:** quotation tidak berubah menjadi Sales Order sehingga proses pengiriman tidak dapat dimulai.
- **Perbaikan yang diperlukan:** tampilkan alasan validasi yang spesifik; periksa status quotation, pelanggan, baris produk, batas kredit, dan stok tersedia. Pastikan pembuatan Sales Order dan reservasi stok dilakukan dalam satu transaksi database agar tidak tersimpan setengah.
- **Status:** **Open — belum direproduksi ulang.**
- **Bukti yang dibutuhkan:** nomor quotation, role akun, alasan gagal dari aplikasi/log, dan hasil percobaan ulang.

### D-03 — Halaman Pengiriman diblokir

- **Laporan:** halaman Delivery Orders menampilkan pesan akses diblokir.
- **Dampak:** pengguna yang perlu memproses pengiriman tidak dapat memvalidasi barang keluar.
- **Perbaikan yang diperlukan:** cocokkan akun yang masuk dengan matriks role. Validasi pengiriman harus tersedia bagi Kepala Gudang; pengguna Finance dapat melihat informasi yang diperlukan untuk penagihan tetapi tidak mengubah pengiriman. Jika akun Gudang yang sah tetap ditolak, perbaiki pemeriksaan izin server dan pencatatan audit tanpa membuka akses untuk semua role.
- **Status:** **Open — perlu reproduksi dengan akun Gudang.**
- **Bukti yang dibutuhkan:** username/role, URL halaman, pesan blokir, dan catatan audit terkait.

### D-04 — Struk POS tidak bisa dicetak

- **Laporan:** setelah transaksi POS, struk tidak dapat ditampilkan atau dicetak.
- **Dampak:** kasir tidak dapat memberikan bukti pembayaran kepada pelanggan.
- **Perbaikan yang diperlukan:** simpan transaksi dan nomor struk sebelum membuka halaman cetak; sediakan aksi Lihat/Cetak dari riwayat POS; pastikan halaman cetak hanya menampilkan isi struk dan tidak mengandalkan data keranjang yang sudah hilang.
- **Status:** **Open — perlu uji browser/printer.**
- **Bukti yang dibutuhkan:** nomor transaksi, tampilan struk, pratinjau cetak, dan hasil cetak atau pesan browser.

### D-05 — Retur POS tidak dapat diproses menggunakan struk

- **Laporan:** retur bergantung pada struk yang harus bisa dicetak, sementara proses retur tidak dapat dilanjutkan.
- **Dampak:** pengembalian barang/refund dan penyesuaian stok tertahan.
- **Perbaikan yang diperlukan:** hubungkan retur ke transaksi POS dan baris barang asal; validasi jumlah retur agar tidak melebihi jumlah yang dibeli/diretur sebelumnya; catat kondisi barang; posting refund dan restock sesuai aturan.
- **Status:** **Open — perlu uji end-to-end.**
- **Bukti yang dibutuhkan:** nomor struk, barang dan jumlah yang diretur, kondisi barang, hasil saldo stok, dan catatan refund.

### D-06 — Halaman atau aksi Finance terblokir

- **Laporan:** pengguna menyatakan fungsi Finance tidak dapat digunakan.
- **Dampak:** penagihan pelanggan, tagihan vendor, pembayaran, atau persetujuan selisih kas tertunda.
- **Perbaikan yang diperlukan:** pastikan akun Finance memiliki role yang benar dan izin ke halaman Keuangan/Jurnal serta aksi invoice, pembayaran, dan approval yang sesuai. Jangan mengatasi masalah dengan memberi semua role akses Finance.
- **Status:** **Open — perlu reproduksi dengan akun Finance.**
- **Bukti yang dibutuhkan:** username/role, halaman atau tombol yang diblokir, pesan aplikasi, dan hasil pemeriksaan audit log.

### D-07 — Reset progress tidak mengembalikan data awal

- **Laporan:** setelah reset, progress atau transaksi lama masih terlihat atau data awal tidak kembali.
- **Dampak:** demo tidak bisa dimulai dari fixture yang konsisten.
- **Perbaikan yang diperlukan:** pastikan aksi reset memakai akun Owner, lokasi file database aktif yang benar, dan salinan fixture yang sesuai skema. Lakukan backup sebelum reset; setelah pemulihan, buka ulang halaman dan pastikan data berasal dari fixture awal.
- **Status:** **Open — perlu uji pemulihan.**
- **Bukti yang dibutuhkan:** lokasi file database aktif dan fixture, akun/role yang menjalankan reset, waktu reset, serta pemeriksaan data setelah halaman dimuat ulang.
