<div class="space-y-6">

    <!-- Control Panel / Header -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 font-semibold mb-1">
                <span>RantauMart</span>
                <span>/</span>
                <span class="text-slate-800">Manajemen & Operasional</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center space-x-2">
                <span>📊 Dashboard Eksekutif & Operasional</span>
                <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300">
                    Sistem Aktif & Terintegrasi
                </span>
            </h1>
        </div>

        <!-- Action Shortcuts -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="?page=pos" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition flex items-center space-x-1.5">
                <span>🛒 Buka Kasir POS</span>
            </a>
            <a href="?page=sales" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-lg text-xs font-bold transition flex items-center space-x-1">
                <span>💼 Sales Order</span>
            </a>
            <a href="?page=delivery" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-lg text-xs font-bold transition flex items-center space-x-1">
                <span>🚚 Delivery</span>
            </a>
            <a href="?page=purchase" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-lg text-xs font-bold transition flex items-center space-x-1">
                <span>🛒 Purchase</span>
            </a>
            <a href="?page=accounting" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-lg text-xs font-bold transition flex items-center space-x-1">
                <span>💳 Invoices</span>
            </a>
        </div>
    </div>

    <!-- Key Performance Indicators (KPI) Grid -->
    <div>
        <div class="flex items-center justify-between mb-3 px-1">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-600 flex items-center space-x-2">
                <span>🎯</span>
                <span>Ringkasan Parameter Finansial & Operasional PT RantauMart Riau</span>
            </h2>
            <span class="text-xs text-slate-500 font-medium">3 Titik Lokasi: WH-PKU · STORE-PKU · STORE-DUM</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

            <!-- 1. Total On Hand -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:shadow transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Stok Fisik (On Hand)</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        Aktif
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-black text-slate-900">
                        <?= number_format($metrics['total_on_hand'], 0, ',', '.') ?> <span class="text-sm font-semibold text-slate-500">pcs</span>
                    </div>
                    <div class="text-xs text-slate-500 mt-1 flex justify-between">
                        <span>Total Gabungan Semua Lokasi</span>
                        <span class="text-emerald-700 font-semibold">15 SKU Varian</span>
                    </div>
                </div>
            </div>

            <!-- 2. Nilai Persediaan -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:shadow transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Valuasi Persediaan</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        HPP Standar
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-black text-emerald-700">
                        <?= App\Helpers::formatRupiah($metrics['total_stock_value']) ?>
                    </div>
                    <div class="text-xs text-slate-500 mt-1 flex justify-between">
                        <span>Akun 1130 Stock Valuation</span>
                        <span class="text-slate-400">Metode Standar</span>
                    </div>
                </div>
            </div>

            <!-- 3. Piutang (AR) -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:shadow transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Piutang Usaha Pelanggan</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">
                        AR B2B
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-black text-blue-700">
                        <?= App\Helpers::formatRupiah($metrics['total_ar']) ?>
                    </div>
                    <div class="text-xs text-slate-500 mt-1 flex justify-between">
                        <span>Akun 1100 Trade Receivables</span>
                        <span class="text-slate-400">CV Kantin Tunas</span>
                    </div>
                </div>
            </div>

            <!-- 4. Utang (AP) -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:shadow transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Utang Usaha Pemasok</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">
                        AP Vendor
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-black text-amber-700">
                        <?= App\Helpers::formatRupiah($metrics['total_ap']) ?>
                    </div>
                    <div class="text-xs text-slate-500 mt-1 flex justify-between">
                        <span>Akun 2010 Accounts Payable</span>
                        <span class="text-slate-400">PT Pangan Pilihan</span>
                    </div>
                </div>
            </div>

            <!-- 5. Bank -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:shadow transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Kas & Rekening Bank</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800">
                        Likuiditas
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-black text-indigo-700">
                        <?= App\Helpers::formatRupiah($metrics['bank_balance']) ?>
                    </div>
                    <div class="text-xs text-slate-500 mt-1 flex justify-between">
                        <span>Akun 1010 Bank Utama</span>
                        <span class="text-slate-400">BCA / Mandiri</span>
                    </div>
                </div>
            </div>

            <!-- 6. POS Cash Drawer -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:shadow transition">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Kas Fisik Laci Toko</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        Kasir Aktif
                    </span>
                </div>
                <div class="mt-3">
                    <div class="text-2xl font-black text-slate-800">
                        <?= App\Helpers::formatRupiah($metrics['pos_cash']) ?>
                    </div>
                    <div class="text-xs text-slate-500 mt-1 flex justify-between">
                        <span>Akun 1020 POS Cash Drawer</span>
                        <span class="text-emerald-700 font-semibold">Toko Pekanbaru</span>
                    </div>
                </div>
            </div>

            <!-- 7. Available AIR-600 WH-PKU -->
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm hover:shadow transition md:col-span-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Stok Siap Kirim AIR-600 (Gudang WH-PKU)</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-cyan-100 text-cyan-800">
                        Available
                    </span>
                </div>
                <div class="mt-3 flex items-baseline space-x-3">
                    <div class="text-2xl font-black text-cyan-700">
                        <?= $metrics['available_air600_wh'] ?> <span class="text-sm font-semibold text-slate-500">pcs Tersedia</span>
                    </div>
                    <div class="text-xs text-slate-600">
                        (Fisik Gudang: <strong>80</strong> pcs − Dicadangkan Pesanan: <strong>8</strong> pcs = <strong>72</strong> pcs Siap Jual)
                    </div>
                </div>
                <div class="text-xs text-slate-500 mt-2">
                    Mekanisme Otomatis: <code>Stok Tersedia = Stok Fisik (On Hand) − Dicadangkan Pesanan (Reserved)</code>
                </div>
            </div>

        </div>
    </div>

    <!-- Location Valuation & Company Equity Section -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <!-- WH-PKU -->
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-purple-800 bg-purple-100 px-2 py-0.5 rounded">WH-PKU</span>
                <span class="text-xs text-slate-400 font-medium">Gudang Pusat Pekanbaru</span>
            </div>
            <div class="mt-2 text-xl font-black text-slate-800">
                <?= App\Helpers::formatRupiah($metrics['val_wh_pku']) ?>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">
                Fasilitas Distribusi B2B & Penerimaan Vendor
            </div>
        </div>

        <!-- STORE-PKU -->
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-blue-800 bg-blue-100 px-2 py-0.5 rounded">STORE-PKU</span>
                <span class="text-xs text-slate-400 font-medium">Minimarket Retail Pekanbaru</span>
            </div>
            <div class="mt-2 text-xl font-black text-slate-800">
                <?= App\Helpers::formatRupiah($metrics['val_store_pku']) ?>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">
                Operasional Kasir POS & Penjualan Langsung
            </div>
        </div>

        <!-- STORE-DUM -->
        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-teal-800 bg-teal-100 px-2 py-0.5 rounded">STORE-DUM</span>
                <span class="text-xs text-slate-400 font-medium">Minimarket Retail Dumai</span>
            </div>
            <div class="mt-2 text-xl font-black text-slate-800">
                <?= App\Helpers::formatRupiah($metrics['val_store_dum']) ?>
            </div>
            <div class="text-[11px] text-slate-500 mt-1">
                Persediaan Toko Cabang & Kasir Retail
            </div>
        </div>
    </div>

    <!-- Recent Audit Logs Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center space-x-2">
                <span>🛡️</span>
                <span>Audit Trail & Log Aktivitas Sistem</span>
            </h3>
            <span class="text-xs text-slate-400">Jejak Mutasi & Perubahan Status Dokumen Transaksi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 uppercase font-semibold border-b border-slate-200">
                        <th class="py-2.5 px-3">Waktu</th>
                        <th class="py-2.5 px-3">Aktor</th>
                        <th class="py-2.5 px-3">Aksi</th>
                        <th class="py-2.5 px-3">Entitas</th>
                        <th class="py-2.5 px-3">ID Dokumen</th>
                        <th class="py-2.5 px-3">Rincian Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php 
                    $audits = $dashboardModel->getRecentAudits(6);
                    if (empty($audits)): ?>
                        <tr><td colspan="6" class="py-4 text-center text-slate-400">Belum ada riwayat audit.</td></tr>
                    <?php else:
                        foreach ($audits as $a): ?>
                            <tr class="hover:bg-slate-50 font-mono text-[11px]">
                                <td class="py-2 px-3 text-slate-500"><?= htmlspecialchars($a['created_at']) ?></td>
                                <td class="py-2 px-3 font-bold text-slate-800"><?= htmlspecialchars($a['actor_username']) ?></td>
                                <td class="py-2 px-3">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]">
                                        <?= htmlspecialchars($a['action']) ?>
                                    </span>
                                </td>
                                <td class="py-2 px-3 text-slate-600"><?= htmlspecialchars($a['entity_name']) ?></td>
                                <td class="py-2 px-3 font-bold text-indigo-700"><?= htmlspecialchars($a['entity_id']) ?></td>
                                <td class="py-2 px-3 text-slate-600 font-sans truncate max-w-xs"><?= htmlspecialchars($a['new_values'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach;
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
