<div class="space-y-6">

    <!-- Header -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 font-semibold mb-1">
                <span>Inventory & Accounting</span>
                <span>/</span>
                <span class="text-slate-800">Manajemen Retur</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">🔄 Retur Penjualan & Pengembalian Dana (Refund & Nota Kredit)</h1>
        </div>
        <div class="flex items-center space-x-3 text-xs">
            <span class="px-3 py-1 bg-rose-50 text-rose-800 rounded-lg font-bold border border-rose-200">
                Penyesuaian Stok, Pembalikan Pendapatan, PPN & Piutang Terintegrasi
            </span>
        </div>
    </div>

    <!-- Alert / Messages -->
    <?php if (!empty($_GET['error'])): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-900 text-xs font-bold">❌ <?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($_GET['success'])): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-900 text-xs font-bold">✅ <?= htmlspecialchars($_GET['success']) ?></div>
    <?php endif; ?>

    <!-- Two Columns: POS Cash Refund & B2B Credit Note -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Form 1: POS Cash Refund -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="flex justify-between items-center pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-sm flex items-center space-x-2">
                    <span>🏪</span>
                    <span>Retur Kasir Toko Retail (Pengembalian Tunai / Refund)</span>
                </h3>
                <span class="text-[10px] bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded">Restockable</span>
            </div>
            <p class="text-xs text-slate-500">
                Pengembalian dana tunai kepada pembeli minimarket dari struk kasir toko. Kas laci disesuaikan dan barang layak jual dipulihkan otomatis ke stok toko.
            </p>

            <form method="POST" action="?action=process_pos_refund" class="space-y-3 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Struk sumber (Paid Receipt)</label>
                    <select name="source_order_id" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-bold">
                        <?php foreach ($posReceipts as $receipt): ?>
                            <option value="<?= (int)$receipt['id'] ?>"><?= htmlspecialchars($receipt['order_number'] . ' · ' . $receipt['location_code'] . ' · ' . App\Helpers::formatRupiah($receipt['grand_total'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Produk pada Struk</label>
                    <select name="product_id" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-bold">
                        <?php foreach ($products as $product): ?><option value="<?= (int)$product['id'] ?>"><?= htmlspecialchars($product['sku'] . ' - ' . $product['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Retur</label>
                        <input type="number" name="return_qty" value="1" min="1" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kondisi Barang</label>
                        <select name="condition" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-bold">
                            <option value="resalable">Layak Jual (Kembalikan ke Stok)</option>
                            <option value="damaged">Rusak (Hapuskan)</option>
                        </select>
                    </div>
                </div>
                <div class="pt-3">
                    <button type="submit" class="w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition">
                        Proses Pengembalian Tunai Kasir
                    </button>
                </div>
            </form>
        </div>

        <!-- Form 2: B2B Customer Return & Credit Note -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="flex justify-between items-center pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-sm flex items-center space-x-2">
                    <span>🏢</span>
                    <span>Retur Penjualan Grosir B2B (Nota Kredit / Credit Note)</span>
                </h3>
                <span class="text-[10px] bg-blue-100 text-blue-800 font-bold px-2 py-0.5 rounded">Credit Note AR</span>
            </div>
            <p class="text-xs text-slate-500">
                Penerbitan Nota Kredit atas barang yang dikembalikan pelanggan grosir. Mengurangi saldo piutang (AR) dan memulihkan stok barang ke gudang pusat.
            </p>

            <form method="POST" action="?action=process_b2b_return" class="space-y-3 pt-2">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Sales Order sumber (delivered)</label>
                    <select name="source_order_id" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-bold">
                        <?php foreach ($deliveredSalesOrders as $order): ?>
                            <option value="<?= (int)$order['id'] ?>"><?= htmlspecialchars($order['order_number'] . ' · ' . $order['customer_code'] . ' ' . $order['customer_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Produk Diretur</label>
                        <select name="product_id" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-bold">
                            <?php foreach ($products as $product): ?><option value="<?= (int)$product['id'] ?>"><?= htmlspecialchars($product['sku'] . ' - ' . $product['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kuantitas Retur (pcs)</label>
                        <input type="number" name="return_qty" value="1" min="1" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg font-bold">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kondisi barang</label>
                    <select name="condition" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg"><option value="resalable">Layak jual</option><option value="damaged">Rusak (write-off)</option></select>
                </div>
                <div class="pt-3">
                    <button type="submit" class="w-full py-2.5 bg-[#714B67] hover:bg-[#593B52] text-white rounded-xl text-xs font-bold shadow-md transition">
                        Terbitkan Nota Kredit (Credit Note)
                    </button>
                </div>
            </form>
        </div>

    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200"><h2 class="text-sm font-bold">Riwayat retur tertaut ke dokumen asal</h2></div>
        <div class="overflow-x-auto"><table class="w-full text-left text-xs"><thead><tr class="bg-slate-100 text-slate-500 uppercase"><th class="p-3">Nomor Retur</th><th class="p-3">Sumber</th><th class="p-3">Jenis</th><th class="p-3">SKU</th><th class="p-3">Qty</th><th class="p-3">Kondisi</th><th class="p-3">Status</th></tr></thead><tbody class="divide-y divide-slate-100"><?php foreach ($returnsHistory as $ret): ?><tr><td class="p-3 font-mono font-bold"><?= htmlspecialchars($ret['return_number']) ?></td><td class="p-3"><?= htmlspecialchars(strtoupper($ret['source_type']) . ' #' . $ret['source_id']) ?></td><td class="p-3"><?= htmlspecialchars($ret['return_number']) ?></td><td class="p-3"><?= htmlspecialchars($ret['sku']) ?></td><td class="p-3"><?= (int)$ret['qty'] ?></td><td class="p-3"><?= htmlspecialchars($ret['condition']) ?></td><td class="p-3"><?= htmlspecialchars($ret['status']) ?></td></tr><?php endforeach; ?></tbody></table></div>
    </div>

</div>
