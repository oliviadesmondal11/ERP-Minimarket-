<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru — PT RantauMart Riau ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col justify-between antialiased">

    <!-- Top Header -->
    <header class="bg-[#714B67] text-white py-3 px-6 shadow-sm">
        <div class="max-w-4xl mx-auto flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-amber-400 text-slate-900 font-black text-sm flex items-center justify-center shadow">
                    RM
                </div>
                <div>
                    <h1 class="font-extrabold text-base tracking-tight leading-none">PT RantauMart Riau</h1>
                    <span class="text-[11px] text-white/70">Pendaftaran Pengguna ERP</span>
                </div>
            </div>
            <a href="?page=login" class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 transition">
                &larr; Kembali ke Login
            </a>
        </div>
    </header>

    <!-- Main Form Container -->
    <main class="max-w-2xl w-full mx-auto px-4 py-8 flex-grow flex flex-col justify-center">
        
        <?php if (!empty($_GET['error'])): ?>
            <div class="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center space-x-2 shadow-sm">
                <span>⚠️</span>
                <span><?= htmlspecialchars($_GET['error']) ?></span>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl border border-slate-200 p-8 shadow-sm">
            <div class="mb-6">
                <div class="inline-block px-2.5 py-1 rounded-md bg-purple-100 text-[#714B67] text-xs font-bold mb-2">
                    Registrasi Karyawan
                </div>
                <h2 class="text-2xl font-black text-slate-900 tracking-tight">Buat Akun ERP Baru</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Silakan isi formulir di bawah ini untuk mendaftarkan akun staf PT RantauMart Riau. Akun langsung aktif dan dapat digunakan.
                </p>
            </div>

            <form action="?action=register" method="POST" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               name="full_name" 
                               required 
                               placeholder="Contoh: Muhammad Ikhsan" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#714B67] focus:outline-none focus:bg-white transition">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Username <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               name="username" 
                               required 
                               placeholder="Contoh: sales.ikhsan" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#714B67] focus:outline-none focus:bg-white transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Alamat Email <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" 
                               name="email" 
                               required 
                               placeholder="ikhsan@rantaumart.co.id" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#714B67] focus:outline-none focus:bg-white transition">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Peran awal
                        </label>
                        <input type="text" value="Sales & CRM (akses awal)" readonly class="w-full px-3.5 py-2.5 bg-slate-100 border border-slate-300 rounded-xl text-sm text-slate-600">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Kata Sandi (Password) <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" 
                               name="password" 
                               required 
                               placeholder="Minimal 6 karakter" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#714B67] focus:outline-none focus:bg-white transition">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Konfirmasi Kata Sandi <span class="text-rose-500">*</span>
                        </label>
                        <input type="password" 
                               name="password_confirm" 
                               required 
                               placeholder="Ulangi kata sandi" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#714B67] focus:outline-none focus:bg-white transition">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" 
                            class="w-full py-3 bg-[#714B67] hover:bg-[#593B52] text-white font-bold rounded-xl text-sm shadow-md transition flex items-center justify-center space-x-2">
                        <span>Daftarkan Akun & Masuk</span>
                        <span>&rarr;</span>
                    </button>
                </div>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-100 text-center">
                <p class="text-xs text-slate-500">
                    Sudah memiliki akun? 
                    <a href="?page=login" class="font-bold text-[#714B67] hover:underline">
                        Masuk di sini
                    </a>
                </p>
            </div>
        </div>
    </main>

    <!-- Bottom Footer -->
    <footer class="text-center py-4 text-xs text-slate-400 border-t border-slate-200">
        PT RantauMart Riau &copy; 2026 — Sistem Informasi ERP Retail Terintegrasi
    </footer>

</body>
</html>
