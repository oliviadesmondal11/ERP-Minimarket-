# RantauMart ERP — Demo Vercel

Paket ini memakai aplikasi Python ERP terbaru sebagai demo online. Tampilan dan data contoh dapat dilihat berdasarkan role. Paket ini **tidak memakai layanan database online**: file SQLite contoh disertakan bersama aplikasi dan dibuka dalam mode hanya-baca.

> **Batas demo:** login dapat dicoba dengan username akun contoh dan kata sandi apa pun. Perubahan transaksi, stok, pembayaran, retur, reset data, maupun aksi lain tidak disimpan. Data contoh sama untuk semua pengunjung. Jangan masukkan data sungguhan.

## Isi paket

- `app.py` — aplikasi web dan aturan akses role.
- `api/index.py` — penghubung aplikasi ke Python Functions Vercel serta mode demo hanya-baca.
- `database/rantaumart.db` — fixture SQLite yang digunakan untuk menampilkan data contoh.
- `vercel.json` — rute agar URL aplikasi diteruskan ke Python Function.

## Deploy dari GitHub ke Vercel

1. Buat repository GitHub baru, misalnya `rantau-mart-vercel-demo`.
2. Unggah **isi folder ini** ke root repository. Pastikan `vercel.json`, `app.py`, folder `api`, dan folder `database` terlihat di halaman utama repository.
3. Masuk ke Vercel, pilih **Add New → Project**, lalu impor repository tersebut.
4. Biarkan pengaturan build dan output menggunakan nilai default. Tidak perlu mengisi **Start Command**; Vercel menjalankan `api/index.py` sebagai Python Function.
5. Klik **Deploy**, lalu buka URL yang diberikan Vercel.

Setiap perubahan yang di-push ke branch yang terhubung akan memicu deployment baru.

## Login demo

Gunakan username salah satu akun contoh yang tersedia di layar login. Untuk paket demo, kata sandi tidak diperiksa. Hak akses halaman tetap mengikuti role akun.

## Menjalankan lokal

Perlu Python 3.10 atau lebih baru. Dari folder ini jalankan:

```powershell
python app.py
```

Lalu buka `http://127.0.0.1:8020`.

## Catatan penting

Vercel cocok untuk menampilkan demo ini, bukan menjalankan ERP dengan transaksi yang perlu bertahan atau dibagikan. Penyimpanan filesystem Function tidak bersifat persisten. Untuk POS, quotation, pembelian, retur, dan transaksi lain yang harus tetap tersimpan setelah refresh atau dipakai banyak anggota, aplikasi memerlukan database online dan backend yang mendukung penyimpanan persisten.
