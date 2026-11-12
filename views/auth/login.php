<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk ke Sistem — PT RantauMart Riau ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col justify-between antialiased">

    <!-- Top Simple Header -->
    <header class="bg-[#714B67] text-white py-3 px-6 shadow-sm">
        <div class="max-w-6xl mx-auto flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-amber-400 text-slate-900 font-black text-sm flex items-center justify-center shadow">
                    RM
                </div>
                <div>
                    <h1 class="font-extrabold text-base tracking-tight leading-none">PT RantauMart Riau</h1>
                    <span class="text-[11px] text-white/70">Enterprise Resource Planning (ERP)</span>
                </div>
            </div>
            <a href="?page=register" class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 transition">
                Daftar Akun Baru &rarr;
            </a>
        </div>
    </header>

    <!-- Main Container -->
    <main class="max-w-6xl w-full mx-auto px-4 py-8 flex-grow flex flex-col justify-center">
        
        <?php if (!empty($_GET['success'])): ?>
            <div class="max-w-md mx-auto w-full mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center space-x-2 shadow-sm">
                <span>✅</span>
                <span><?= htmlspecialchars($_GET['success']) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($_GET['error'])): ?>
            <div class="max-w-md mx-auto w-full mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium flex items-center space-x-2 shadow-sm">
                <span>⚠️</span>
                <span><?= htmlspecialchars($_GET['error']) ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- Left Column: Standard Login Form -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-7 shadow-sm">
                <div class="mb-6">
                    <div class="inline-block px-2.5 py-1 rounded-md bg-purple-100 text-[#714B67] text-xs font-bold mb-2">
                        Portal Otentikasi
                    </div>
                    <h2 class="text-2xl font-black text-slate-900 tracking-tight">Selamat Datang</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Masukkan nama pengguna (username) dan kata sandi Anda untuk mengakses operasional perusahaan.
                    </p>
                </div>

                <form id="loginForm" action="?action=login" method="POST" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Username atau Alamat Email
                        </label>
                        <input type="text" 
                               name="username" 
                               id="input_username"
                               required 
                               placeholder="Contoh: sales.putri" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#714B67] focus:outline-none focus:bg-white transition">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">
                                Kata Sandi (Password)
                            </label>
                            <span class="text-[11px] text-slate-400">Default: password123</span>
                        </div>
                        <input type="password" 
                               name="password" 
                               id="input_password"
                               required 
                               placeholder="••••••••" 
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-[#714B67] focus:outline-none focus:bg-white transition">
                    </div>

                    <button type="submit" 
                            class="w-full py-3 bg-[#714B67] hover:bg-[#593B52] text-white font-bold rounded-xl text-sm shadow-md transition flex items-center justify-center space-x-2">
                        <span>Masuk ke Sistem</span>
                        <span>&rarr;</span>
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-slate-100 text-center">
                    <p class="text-xs text-slate-500">
                        Belum terdaftar sebagai karyawan? 
                        <a href="?page=register" class="font-bold text-[#714B67] hover:underline">
                            Daftar Akun Baru (Sign Up)
                        </a>
                    </p>
                </div>
            </div>

            <!-- Right Column: Quick Sign-In / Role Switcher -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-7 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-black text-slate-900 tracking-tight flex items-center space-x-2">
                            <span>👥</span>
                            <span>Pilih Akun Staf Perusahaan (1-Click Sign-In)</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Klik pada salah satu profil karyawan di bawah ini untuk langsung masuk tanpa mengetik kata sandi:
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
                    
                    <!-- 1. Putri Aulia -->
                    <a href="#loginForm" onclick="fillDemoAccount('sales.putri'); return false;"
                       class="group p-3.5 rounded-xl border border-slate-200 hover:border-purple-300 hover:bg-purple-50/50 transition flex items-start space-x-3 text-left">
                        <div class="w-10 h-10 rounded-full bg-purple-100 text-purple-700 font-extrabold flex items-center justify-center text-sm group-hover:scale-105 transition shrink-0">
                            PA
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-xs text-slate-900 group-hover:text-purple-800 transition">Putri Aulia</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800">Sales</span>
                            </div>
                            <span class="block text-[11px] text-slate-500">Manajer Penjualan & CRM</span>
                            <span class="block text-[10px] text-slate-400 font-mono mt-0.5">sales.putri</span>
                        </div>
                    </a>

                    <!-- 2. Deni Pratama -->
                    <a href="#loginForm" onclick="fillDemoAccount('wh.deni'); return false;"
                       class="group p-3.5 rounded-xl border border-slate-200 hover:border-blue-300 hover:bg-blue-50/50 transition flex items-start space-x-3 text-left">
                        <div class="w-10 h-10 rounded-full bg-blue-100 text-blue-700 font-extrabold flex items-center justify-center text-sm group-hover:scale-105 transition shrink-0">
                            DP
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-xs text-slate-900 group-hover:text-blue-800 transition">Deni Pratama</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">Gudang</span>
                            </div>
                            <span class="block text-[11px] text-slate-500">Kepala Gudang & Inventory</span>
                            <span class="block text-[10px] text-slate-400 font-mono mt-0.5">wh.deni</span>
                        </div>
                    </a>

                    <!-- 3. Mira Salsabila -->
                    <a href="#loginForm" onclick="fillDemoAccount('proc.mira'); return false;"
                       class="group p-3.5 rounded-xl border border-slate-200 hover:border-amber-300 hover:bg-amber-50/50 transition flex items-start space-x-3 text-left">
                        <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-700 font-extrabold flex items-center justify-center text-sm group-hover:scale-105 transition shrink-0">
                            MS
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-xs text-slate-900 group-hover:text-amber-800 transition">Mira Salsabila</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">Pengadaan</span>
                            </div>
                            <span class="block text-[11px] text-slate-500">Manajer Procurement / PO</span>
                            <span class="block text-[10px] text-slate-400 font-mono mt-0.5">proc.mira</span>
                        </div>
                    </a>

                    <!-- 4. Arif Firmansyah -->
                    <a href="#loginForm" onclick="fillDemoAccount('fin.arif'); return false;"
                       class="group p-3.5 rounded-xl border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/50 transition flex items-start space-x-3 text-left">
                        <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 font-extrabold flex items-center justify-center text-sm group-hover:scale-105 transition shrink-0">
                            AF
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-xs text-slate-900 group-hover:text-emerald-800 transition">Arif Firmansyah</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Finance</span>
                            </div>
                            <span class="block text-[11px] text-slate-500">Kepala Finance & Akuntansi</span>
                            <span class="block text-[10px] text-slate-400 font-mono mt-0.5">fin.arif</span>
                        </div>
                    </a>

                    <!-- 5. Rani Oktaviani -->
                    <a href="#loginForm" onclick="fillDemoAccount('pos.rani'); return false;"
                       class="group p-3.5 rounded-xl border border-slate-200 hover:border-rose-300 hover:bg-rose-50/50 transition flex items-start space-x-3 text-left">
                        <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-700 font-extrabold flex items-center justify-center text-sm group-hover:scale-105 transition shrink-0">
                            RO
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-xs text-slate-900 group-hover:text-rose-800 transition">Rani Oktaviani</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">Kasir Toko</span>
                            </div>
                            <span class="block text-[11px] text-slate-500">Supervisor Kasir Toko PKU</span>
                            <span class="block text-[10px] text-slate-400 font-mono mt-0.5">pos.rani</span>
                        </div>
                    </a>

                    <!-- 6. Budi Haryanto -->
                    <a href="#loginForm" onclick="fillDemoAccount('owner.budi'); return false;"
                       class="group p-3.5 rounded-xl border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition flex items-start space-x-3 text-left">
                        <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-700 font-extrabold flex items-center justify-center text-sm group-hover:scale-105 transition shrink-0">
                            BH
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-xs text-slate-900 group-hover:text-indigo-800 transition">Budi Haryanto</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800">Direksi</span>
                            </div>
                            <span class="block text-[11px] text-slate-500">Direktur Operasional & Pemilik</span>
                            <span class="block text-[10px] text-slate-400 font-mono mt-0.5">owner.budi</span>
                        </div>
                    </a>

                </div>

<script>
function fillDemoAccount(username) {
    document.getElementById('input_username').value = username;
    document.getElementById('input_password').value = 'password123';
    document.getElementById('input_password').focus();
}
</script>
                <!-- Database status badge -->
                <div class="mt-6 p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs text-slate-600">
                    <div class="flex items-center space-x-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="font-semibold">Koneksi Database Aktif:</span>
                        <span class="font-mono px-2 py-0.5 rounded bg-white border border-slate-200 font-bold text-slate-800 uppercase">
                            <?= strtoupper(App\Database::getActiveDriver()) ?>
                        </span>
                    </div>
                    <span class="text-[11px] text-slate-400">PT RantauMart Riau &copy; 2026</span>
                </div>
            </div>

        </div>
    </main>

    <!-- Bottom Footer -->
    <footer class="text-center py-4 text-xs text-slate-400 border-t border-slate-200">
        Aplikasi Web ERP Minimarket PT RantauMart Riau — Terinspirasi Pola Arsitektur Odoo Web 17.0
    </footer>

</body>
</html>
