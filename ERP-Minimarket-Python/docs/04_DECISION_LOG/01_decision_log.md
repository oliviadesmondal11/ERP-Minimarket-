# Decision Log — RantauMart ERP

Dokumen ini merangkum keputusan atas perbedaan kebutuhan dan kontrol antarbagian. Keputusan bisnis di bawah ini mengikuti catatan skenario proyek; implementasi saat ini dicocokkan dengan aplikasi Python di folder ERP-Minimarket-Python.

> **Catatan bukti:** ID T di bawah adalah rujukan skenario pengujian dari catatan proyek. Dokumen ini tidak menyatakan skenario tersebut lulus. Hasil aktual dan buktinya harus dicatat pada dokumen Test Results dan Evidence Testing.

## Ringkasan keputusan

| Isu | Keputusan | Pihak yang terdampak |
| --- | --- | --- |
| Penagihan pesanan B2B | Tagih berdasarkan barang yang sudah dikirim dan belum pernah ditagih | Sales, Gudang, Finance, pelanggan |
| Stok POS | Tolak checkout yang melebihi stok tersedia di lokasi toko | Kasir, Gudang, pelanggan |
| Tagihan vendor | Tagih barang yang diterima dan lolos QC, sesuai jumlah yang belum ditagih | Pengadaan, Gudang/QC, Finance, vendor |
| Selisih penutupan kasir | Minta persetujuan Finance sebelum sesi dengan selisih ditutup dan settlement dibukukan | Kasir, Finance |
| Hak akses role | Pisahkan izin halaman dan aksi menurut role; tolak serta catat percobaan yang tidak berizin | Semua pengguna, Owner, Finance |

## 1. Penagihan penjualan B2B — SR-01 vs SR-02

**Perbedaan kebutuhan.** Sales membutuhkan proses penagihan yang cepat setelah Sales Order dikonfirmasi. Gudang dan pelanggan membutuhkan tagihan yang sesuai dengan barang yang benar-benar diterima.

**Pilihan yang dipertimbangkan.**

- **SR-01:** tagih seluruh kuantitas pesanan setelah Sales Order dikonfirmasi.
- **SR-02:** tagih kuantitas yang sudah dikirim dan belum pernah ditagih.

**Keputusan.** Gunakan SR-02. Invoice pelanggan hanya dapat dibuat untuk delivered_qty - invoiced_qty yang masih positif.

**Alasan dan dampak.** Keputusan ini mencegah penagihan atas barang yang belum dikirim. Sales perlu menunggu pembaruan pengiriman dari Gudang; Finance menagih berdasarkan realisasi pengiriman.

**Kontrol/mitigasi.** Catat pengiriman tepat waktu dan tampilkan pesanan yang sudah terkirim tetapi belum ditagih agar Finance dapat menindaklanjuti.

**Pemetaan aplikasi.** Aksi pembuatan invoice pelanggan memilih baris pesanan dengan kuantitas terkirim yang lebih besar daripada kuantitas tertagih. Rujukan skenario: T-SO-INV-01 dan T-SO-INV-02 (catatan sumber).

## 2. Stok checkout POS — SR-03 vs SR-04

**Perbedaan kebutuhan.** Kasir perlu melayani transaksi dengan cepat. Gudang dan Finance membutuhkan stok tercatat yang tidak menjadi negatif dan dapat dipertanggungjawabkan.

**Pilihan yang dipertimbangkan.**

- **SR-03:** izinkan checkout walaupun jumlah melebihi stok tersedia di sistem.
- **SR-04:** tolak checkout jika jumlah melebihi stok tersedia di lokasi toko.

**Keputusan.** Gunakan SR-04. Checkout harus lolos pemeriksaan stok tersedia sebelum transaksi disimpan.

**Alasan dan dampak.** Aturan ini menjaga integritas stok. Jika jumlah fisik berbeda dari sistem, transaksi dapat tertahan sampai data stok diperiksa dan dikoreksi melalui proses resmi.

**Kontrol/mitigasi.** Gudang memeriksa selisih persediaan dan melakukan koreksi yang memiliki jejak audit. Kasir diberi informasi saat stok tidak mencukupi.

**Pemetaan aplikasi.** Hak aksi POS dibatasi untuk Kasir/Owner; proses checkout memvalidasi barang dan jumlah. Rujukan skenario: T-POS-STK-01 dan T-POS-STK-02 (catatan sumber).

## 3. Tagihan pemasok — SR-05 vs SR-06

**Perbedaan kebutuhan.** Pengadaan dan vendor membutuhkan proses pembayaran yang tidak tertunda. Gudang/QC dan Finance membutuhkan bukti bahwa jumlah yang ditagih benar-benar diterima dan layak.

**Pilihan yang dipertimbangkan.**

- **SR-05:** buat tagihan untuk seluruh jumlah pada Purchase Order.
- **SR-06:** tagih jumlah yang diterima dan lolos pemeriksaan QC, setelah memperhitungkan jumlah yang sudah ditagih.

**Keputusan.** Gunakan SR-06. Tagihan vendor mengikuti kuantitas diterima yang lolos QC dan belum pernah ditagih (pencocokan PO, penerimaan, dan tagihan).

**Alasan dan dampak.** Barang yang rusak atau ditolak tidak menjadi utang perusahaan. Pengadaan dan Finance perlu menunggu pencatatan penerimaan serta QC dari Gudang.

**Kontrol/mitigasi.** Catat jumlah diterima, diterima QC, dan ditolak secara terpisah; simpan alasan penolakan untuk tindak lanjut vendor.

**Pemetaan aplikasi.** Form penerimaan memisahkan jumlah diterima, diterima QC, dan ditolak; pilihan tagihan vendor didasarkan pada kuantitas diterima QC yang belum ditagih. Rujukan skenario: T-PO-BILL-01 dan T-PO-BILL-02 (catatan sumber).

## 4. Penutupan kasir dengan selisih — SR-11 vs SR-12

**Perbedaan kebutuhan.** Kasir dan supervisor toko membutuhkan penutupan shift yang cepat. Finance membutuhkan peninjauan atas selisih kas sebelum pembukuan settlement.

**Pilihan yang dipertimbangkan.**

- **SR-11:** supervisor dapat langsung menutup sesi jika selisih masih di bawah batas tertentu.
- **SR-12:** setiap selisih kas memerlukan persetujuan Finance sebelum sesi ditutup dan settlement dibukukan.

**Keputusan.** Gunakan SR-12. Sesi dengan selisih masuk status menunggu persetujuan; Finance meninjau lalu menyetujui penutupan.

**Alasan dan dampak.** Setiap selisih memiliki penanggung jawab dan dapat ditelusuri. Kasir mungkin perlu menunggu Finance sebelum sesi yang berselisih selesai dibukukan.

**Kontrol/mitigasi.** Simpan nilai kas yang diharapkan, hasil hitung kas, besaran selisih, status persetujuan, dan aktivitas persetujuan dalam riwayat.

**Pemetaan aplikasi.** Sesi tanpa selisih dapat ditutup langsung; sesi dengan selisih menjadi pending_approval, dan aksi persetujuannya dibatasi untuk Finance/Owner. Rujukan skenario: T-31 dan T-32 (catatan sumber).

## 5. Pemisahan role dan percobaan akses — SR-18

**Perbedaan kebutuhan.** Tiap bagian memerlukan akses cepat ke ruang kerja yang relevan. Perusahaan juga perlu membatasi halaman dan aksi sensitif serta memiliki jejak untuk percobaan yang tidak berizin.

**Keputusan.** Aplikasi memakai izin berdasarkan role untuk halaman dan aksi. Setelah login, pengguna diarahkan ke halaman awal role. Aksi atau halaman yang tidak diizinkan ditolak; percobaan akses dicatat beserta alasan pada audit log.

**Role pada aplikasi saat ini.** Sales, Gudang, Pengadaan, Finance, Kasir, dan Owner. Lima role pertama menjalankan proses operasional; Owner adalah profil tambahan untuk pemantauan lintas modul dan administrasi sesuai izin aplikasi.

**Alasan dan dampak.** Pemisahan ini mengurangi perubahan transaksi oleh bagian yang tidak bertanggung jawab. Pengguna tetap dapat melihat modul lintas bagian jika izin baca/halamannya diberikan, tetapi aksi transaksi tetap mengikuti daftar izin role.

**Kontrol/mitigasi.** Periksa izin pada server untuk setiap halaman dan aksi, bukan hanya menyembunyikan tombol. Catat penolakan dan alasan pada audit log agar dapat ditinjau.

**Pemetaan aplikasi.** Aplikasi memiliki daftar izin halaman dan aksi per role, pengalihan ke halaman yang diizinkan, serta pencatatan akses ditolak. Rujukan: SR-18 dan alur akses pada diagram arsitektur.
