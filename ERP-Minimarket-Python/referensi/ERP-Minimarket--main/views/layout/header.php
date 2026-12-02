<?php
$activeRole = $_SESSION['user']['role_code'] ?? '';
$moduleCatalog = [
    ['dashboard', '📊', 'Dashboard', ['owner']],
    ['crm', '📈', 'CRM', ['sales','owner']],
    ['sales', '💼', 'Sales', ['sales','owner']],
    ['purchase', '🛒', 'Purchase', ['procurement','owner']],
    ['stock', '📦', 'Inventory', ['warehouse','owner']],
    ['accounting', '💳', 'Invoicing', ['finance','owner']],
    ['pos', '🏪', 'Point of Sale', ['cashier','owner']],
    ['products', '🏷️', 'Produk SKU', ['sales','warehouse','procurement','owner']],
    ['contacts', '👥', 'Kontak Rekanan', ['sales','procurement','finance','owner']],
    ['delivery', '🚚', 'Delivery', ['sales','warehouse','owner']],
    ['receipt', '📥', 'Receipt QC', ['warehouse','owner']],
    ['pos_close', '🔒', 'POS Closing', ['cashier','finance','owner']],
    ['returns', '↩️', 'Retur', ['cashier','warehouse','finance','owner']],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'ERP RantauMart Riau' ?> — PT RantauMart Riau</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        odoo: {
                            purple: '#714B67',
                            darkPurple: '#593B52',
                            teal: '#017E84',
                            accent: '#F2F2F2',
                            gold: '#F0AD4E'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col antialiased">

    <!-- Top Odoo 17 Navigation Bar -->
    <header class="bg-[#714B67] text-white sticky top-0 z-50 shadow-md">
        <div class="max-w-[1600px] mx-auto px-3 sm:px-6">
            <div class="flex items-center justify-between h-13 py-2">
                
                <!-- Left: Odoo App Switcher Icon & Breadcrumb -->
                <div class="flex items-center space-x-3">
                    <!-- App Switcher Dropdown Toggle -->
                    <div class="relative group">
                        <button type="button" 
                                onclick="toggleAppMenu()" 
                                class="p-2 hover:bg-white/10 rounded-lg text-white font-bold transition-colors flex items-center space-x-1.5 focus:outline-none focus:ring-2 focus:ring-white/40">
                            <!-- 3x3 Grid Icon -->
                            <svg class="w-5 h-5 text-amber-300" fill="currentColor" viewBox="0 0 24 24">
                                <circle cx="4" cy="4" r="2.5"/>
                                <circle cx="12" cy="4" r="2.5"/>
                                <circle cx="20" cy="4" r="2.5"/>
                                <circle cx="4" cy="12" r="2.5"/>
                                <circle cx="12" cy="12" r="2.5"/>
                                <circle cx="20" cy="12" r="2.5"/>
                                <circle cx="4" cy="20" r="2.5"/>
                                <circle cx="12" cy="20" r="2.5"/>
                                <circle cx="20" cy="20" r="2.5"/>
                            </svg>
                            <span class="font-bold text-sm tracking-wide hidden sm:inline">Apps</span>
                        </button>

                        <!-- Apps Grid Modal / Dropdown -->
                        <div id="appDropdown" class="hidden absolute left-0 mt-2 w-84 sm:w-96 bg-white text-slate-800 rounded-2xl shadow-2xl border border-slate-200 p-4 z-50">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-3 px-2">
                                Modul Aplikasi PT RantauMart Riau
                            </div>
                            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                                <?php foreach ($moduleCatalog as [$modulePage, $moduleIcon, $moduleLabel, $moduleRoles]): ?>
                                    <?php if (in_array($activeRole, $moduleRoles, true)): ?>
                                        <a href="?page=<?= htmlspecialchars($modulePage) ?>" class="p-3 rounded-xl hover:bg-slate-100 flex flex-col items-center group transition">
                                            <span class="text-2xl mb-1 group-hover:scale-110 transition"><?= $moduleIcon ?></span>
                                            <span class="font-bold text-slate-700"><?= htmlspecialchars($moduleLabel) ?></span>
                                        </a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Divider -->
                    <span class="text-white/30 text-lg font-light">|</span>

                    <!-- Brand Title & Active Module Name -->
                    <div class="flex items-center space-x-2">
                        <span class="font-extrabold text-base tracking-tight">RantauMart</span>
                        <span class="text-xs px-2 py-0.5 rounded bg-white/15 text-white/90 font-medium hidden sm:inline">
                            <?= $moduleBadge ?? 'Enterprise ERP' ?>
                        </span>
                    </div>

                    <!-- Top Sub-Navigation Links -->
                    <nav class="hidden lg:flex items-center space-x-1 pl-4 text-xs font-semibold text-white/80">
                        <?php if (in_array($activeRole, ['owner'], true)): ?>
                        <a href="?page=dashboard" class="px-2.5 py-1.5 rounded hover:bg-white/10 hover:text-white transition <?= ($currentPage ?? '') === 'dashboard' ? 'bg-white/20 text-white' : '' ?>">Dashboard</a>
                        <?php endif; ?>
                        <?php if (in_array($activeRole, ['sales', 'owner'], true)): ?>
                        <a href="?page=sales" class="px-2.5 py-1.5 rounded hover:bg-white/10 hover:text-white transition <?= ($currentPage ?? '') === 'sales' ? 'bg-white/20 text-white' : '' ?>">Sales Order</a>
                        <?php endif; ?>
                        <?php if (in_array($activeRole, ['sales', 'warehouse', 'owner'], true)): ?>
                        <a href="?page=delivery" class="px-2.5 py-1.5 rounded hover:bg-white/10 hover:text-white transition <?= ($currentPage ?? '') === 'delivery' ? 'bg-white/20 text-white' : '' ?>">Delivery</a>
                        <?php endif; ?>
                        <?php if (in_array($activeRole, ['procurement', 'owner'], true)): ?>
                        <a href="?page=purchase" class="px-2.5 py-1.5 rounded hover:bg-white/10 hover:text-white transition <?= ($currentPage ?? '') === 'purchase' ? 'bg-white/20 text-white' : '' ?>">Purchase</a>
                        <?php endif; ?>
                        <?php if (in_array($activeRole, ['warehouse', 'owner'], true)): ?>
                        <a href="?page=receipt" class="px-2.5 py-1.5 rounded hover:bg-white/10 hover:text-white transition <?= ($currentPage ?? '') === 'receipt' ? 'bg-white/20 text-white' : '' ?>">Receipt QC</a>
                        <?php endif; ?>
                        <?php if (in_array($activeRole, ['warehouse', 'owner'], true)): ?>
                        <a href="?page=stock" class="px-2.5 py-1.5 rounded hover:bg-white/10 hover:text-white transition <?= ($currentPage ?? '') === 'stock' ? 'bg-white/20 text-white' : '' ?>">Stok per Lokasi</a>
                        <?php endif; ?>
                        <?php if (in_array($activeRole, ['finance', 'owner'], true)): ?>
                        <a href="?page=accounting" class="px-2.5 py-1.5 rounded hover:bg-white/10 hover:text-white transition <?= ($currentPage ?? '') === 'accounting' ? 'bg-white/20 text-white' : '' ?>">Invoice & Bills</a>
                        <?php endif; ?>
                        <?php if (in_array($activeRole, ['cashier', 'warehouse', 'finance', 'owner'], true)): ?>
                        <a href="?page=returns" class="px-2.5 py-1.5 rounded hover:bg-white/10 hover:text-white transition <?= ($currentPage ?? '') === 'returns' ? 'bg-white/20 text-white' : '' ?>">Retur</a>
                        <?php endif; ?>
                        <?php if (in_array($activeRole, ['cashier', 'owner'], true)): ?>
                        <a href="?page=pos" class="px-2.5 py-1.5 rounded bg-emerald-500 hover:bg-emerald-600 text-white transition font-bold shadow-sm">Buka Kasir POS</a>
                        <?php endif; ?>
                    </nav>
                </div>

                <!-- Right: Database Pill, Reset & Logged In User Profile -->
                <div class="flex items-center space-x-2.5 text-xs">
                    
                    <!-- Active Database Badge -->
                    <span class="hidden sm:inline-flex items-center space-x-1 px-2 py-0.5 rounded-full bg-white/10 text-white/80 border border-white/15 text-[11px] font-mono">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                        <span class="uppercase font-bold"><?= App\Database::getActiveDriver() ?></span>
                    </span>

                    <!-- Reset Data Button -->
                    <a href="?action=reset_baseline" 
                       onclick="return confirm('Kembalikan seluruh database ke data awal standar RantauMart (1.500 pcs stok fisik, Rp9.628.900 valuasi, dll)?');" 
                       class="hidden md:inline-flex items-center space-x-1 px-2.5 py-1 rounded bg-amber-400/20 hover:bg-amber-400/30 text-amber-200 border border-amber-400/30 font-medium transition" 
                       title="Reset data ke kondisi awal standar">
                        <span>↺ Reset Data Awal</span>
                    </a>

                    <!-- User Account Dropdown -->
                    <div class="relative">
                        <?php 
                        $currentUser = $_SESSION['user'] ?? [
                            'full_name' => 'Putri Aulia',
                            'username' => 'sales.putri',
                            'role_name' => 'Sales & CRM',
                            'role_code' => 'sales'
                        ];
                        $initials = strtoupper(substr($currentUser['full_name'] ?? 'User', 0, 2));
                        ?>
                        <button type="button" 
                                onclick="toggleUserMenu()" 
                                class="flex items-center space-x-2 pl-2 border-l border-white/20 hover:opacity-90 transition focus:outline-none">
                            <div class="w-7 h-7 rounded-full bg-amber-300 text-slate-900 font-extrabold flex items-center justify-center text-xs shadow-inner">
                                <?= $initials ?>
                            </div>
                            <div class="text-right hidden sm:block">
                                <span class="block font-bold text-white leading-tight"><?= htmlspecialchars($currentUser['full_name']) ?></span>
                                <span class="block text-[10px] text-white/70"><?= htmlspecialchars($currentUser['role_name'] ?? 'Karyawan') ?></span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-white/70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <!-- User Profile Menu Modal -->
                        <div id="userDropdown" class="hidden absolute right-0 mt-2 w-64 bg-white text-slate-800 rounded-2xl shadow-2xl border border-slate-200 p-3 z-50">
                            <div class="p-2 border-b border-slate-100 mb-2">
                                <span class="block font-bold text-sm text-slate-900"><?= htmlspecialchars($currentUser['full_name']) ?></span>
                                <span class="block text-xs text-slate-500 font-mono"><?= htmlspecialchars($currentUser['username']) ?></span>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded bg-purple-100 text-purple-800 text-[10px] font-bold">
                                    <?= htmlspecialchars($currentUser['role_name'] ?? 'Staf ERP') ?>
                                </span>
                            </div>
                            
                            <a href="?page=login" class="flex items-center space-x-2 p-2 rounded-xl hover:bg-slate-100 text-xs font-semibold text-slate-700 transition">
                                <span>👥</span>
                                <span>Ganti Akun / Login Cepat</span>
                            </a>
                            <a href="?page=register" class="flex items-center space-x-2 p-2 rounded-xl hover:bg-slate-100 text-xs font-semibold text-slate-700 transition">
                                <span>➕</span>
                                <span>Daftarkan Akun Baru</span>
                            </a>
                            <div class="border-t border-slate-100 my-1"></div>
                            <a href="?action=logout" class="flex items-center space-x-2 p-2 rounded-xl hover:bg-rose-50 text-xs font-bold text-rose-600 transition">
                                <span>🚪</span>
                                <span>Keluar (Logout)</span>
                            </a>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </header>

    <script>
        function toggleAppMenu() {
            const menu = document.getElementById('appDropdown');
            menu.classList.toggle('hidden');
        }
        function toggleUserMenu() {
            const userMenu = document.getElementById('userDropdown');
            userMenu.classList.toggle('hidden');
        }
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('button');
            const menu = document.getElementById('appDropdown');
            const userMenu = document.getElementById('userDropdown');
            
            if (menu && !e.target.closest('#appDropdown') && (!btn || !btn.contains(e.target))) {
                if (!menu.classList.contains('hidden')) menu.classList.add('hidden');
            }
            if (userMenu && !e.target.closest('#userDropdown') && (!btn || !btn.contains(e.target))) {
                if (!userMenu.classList.contains('hidden')) userMenu.classList.add('hidden');
            }
        });
    </script>

    <!-- Main Content Container -->
    <main class="flex-grow max-w-[1600px] w-full mx-auto px-4 sm:px-6 py-6">
