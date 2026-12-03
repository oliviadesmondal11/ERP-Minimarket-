<div class="space-y-6">

    <!-- Header -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 font-semibold mb-1">
                <span>Inventory & Quality Check</span>
                <span>/</span>
                <span class="text-slate-800">Penerimaan Masuk</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">📥 Penerimaan Barang & Kontrol Kualitas (QC)</h1>
        </div>
        <div class="flex items-center space-x-3 text-xs">
            <span class="px-3 py-1 bg-amber-50 text-amber-800 rounded-lg font-bold border border-amber-200">
                Hanya Barang Lolos QC (Accepted) yang Masuk Stok Siap Jual
            </span>
        </div>
    </div>

    <!-- Alert -->
    <?php if (!empty($_GET['error'])): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-900 text-xs font-bold">❌ <?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>
    <?php if (!empty($_GET['success'])): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-900 text-xs font-bold">✅ <?= htmlspecialchars($_GET['success']) ?></div>
    <?php endif; ?>

    <!-- Receipts Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
            <h2 class="text-sm font-bold text-slate-800">Daftar Penerimaan Barang dari Vendor</h2>
            <span class="text-xs text-slate-500 font-medium">Pemeriksaan Kualitas: Kuantitas Lolos (Accepted) vs Ditolak/Rusak (Rejected)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-100/70 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-200">
                        <th class="py-3 px-4">No. Penerimaan</th>
                        <th class="py-3 px-4">No. PO</th>
                        <th class="py-3 px-4">Pemasok</th>
                        <th class="py-3 px-4">Gudang</th>
                        <th class="py-3 px-4">SKU Barang</th>
                        <th class="py-3 px-4 text-right">Dipesan</th>
                        <th class="py-3 px-4 text-right">Diterima Fisik</th>
                        <th class="py-3 px-4 text-right">Lolos QC (Accepted)</th>
                        <th class="py-3 px-4 text-right">Ditolak (Rejected)</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-center">Form Inspeksi QC</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($receipts)): ?>
                        <tr><td colspan="11" class="py-6 text-center text-slate-400">Belum ada dokumen penerimaan aktif. Buat Purchase Order terlebih dahulu.</td></tr>
                    <?php else: foreach ($receipts as $r): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-4 font-mono font-bold text-indigo-700">WH/IN/<?= str_pad($r['id'], 5, '0', STR_PAD_LEFT) ?></td>
                            <td class="py-3 px-4 font-mono font-bold text-slate-900"><?= htmlspecialchars($r['po_number']) ?></td>
                            <td class="py-3 px-4 font-bold text-slate-800"><?= htmlspecialchars($r['vendor_name']) ?></td>
                            <td class="py-3 px-4 font-mono text-purple-700 font-bold"><?= htmlspecialchars($r['location_code']) ?></td>
                            <td class="py-3 px-4 font-semibold text-slate-800"><?= htmlspecialchars($r['product_sku']) ?></td>
                            <td class="py-3 px-4 text-right font-mono font-bold"><?= (int)$r['ordered_qty'] ?></td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-slate-800"><?= (int)$r['received_qty'] ?></td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-700"><?= (int)$r['accepted_qty'] ?></td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-rose-700"><?= (int)$r['rejected_qty'] ?></td>
                            <td class="py-3 px-4">
                                <?php if ($r['po_status'] === 'done'): ?>
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">RECEIVED</span>
                                <?php elseif ($r['received_qty'] > 0): ?>
                                    <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-bold text-[10px]">PARTIAL</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">READY</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <?php if (in_array($r['po_status'], ['confirmed', 'partially_received'], true)): ?>
                                    <form method="POST" action="?action=validate_receipt" class="inline-flex items-center space-x-1">
                                        <input type="hidden" name="po_id" value="<?= $r['po_id'] ?>">
                                        <input type="hidden" name="product_id" value="<?= $r['product_id'] ?>">
                                        <input type="number" name="received_qty" value="<?= (int)$r['ordered_qty'] - (int)$r['received_qty'] ?>" min="1" max="<?= (int)$r['ordered_qty'] - (int)$r['received_qty'] ?>" oninput="syncQcQuantities(this)" required class="w-16 px-1.5 py-1 text-xs border border-slate-300 rounded text-center" title="Received Qty">
                                        
                                        <div class="flex items-center space-x-1">
                                            <input type="number" name="accepted_qty" value="<?= (int)$r['ordered_qty'] - (int)$r['received_qty'] ?>" oninput="syncQcQuantities(this)" min="0" max="<?= (int)$r['ordered_qty'] - (int)$r['received_qty'] ?>" 
                                                   class="w-14 px-1.5 py-1 text-xs border border-emerald-300 rounded font-bold text-center text-emerald-800" title="Accepted (Lolos QC)">
                                            <input type="number" name="rejected_qty" value="0" oninput="syncQcQuantities(this)" min="0" max="<?= (int)$r['ordered_qty'] - (int)$r['received_qty'] ?>" 
                                                   class="w-14 px-1.5 py-1 text-xs border border-rose-300 rounded font-bold text-center text-rose-800" title="Rejected (Cacat/Ditolak)">
                                            <button type="submit" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-xs font-bold transition">
                                                Simpan Receipt
                                            </button>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <a href="?page=accounting&tab=bills" class="text-xs text-indigo-600 font-bold hover:underline">Siap Terbitkan Tagihan Vendor &rarr;</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200"><h2 class="text-sm font-bold">Receipt documents & audit links</h2></div>
        <div class="overflow-x-auto"><table class="w-full text-left text-xs"><thead><tr class="bg-slate-100 text-slate-500 uppercase"><th class="p-3">Receipt</th><th class="p-3">PO</th><th class="p-3">Vendor</th><th class="p-3">SKU</th><th class="p-3">Received</th><th class="p-3">Accepted</th><th class="p-3">Rejected</th><th class="p-3">Status</th></tr></thead><tbody class="divide-y divide-slate-100"><?php foreach ($receiptHistory as $rh): ?><tr><td class="p-3 font-mono font-bold"><?= htmlspecialchars($rh['receipt_number']) ?></td><td class="p-3"><?= htmlspecialchars($rh['po_number']) ?></td><td class="p-3"><?= htmlspecialchars($rh['vendor_code'] . ' - ' . $rh['vendor_name']) ?></td><td class="p-3"><?= htmlspecialchars($rh['sku']) ?></td><td class="p-3"><?= (int)$rh['received_qty'] ?></td><td class="p-3 text-emerald-700 font-bold"><?= (int)$rh['accepted_qty'] ?></td><td class="p-3 text-rose-700 font-bold"><?= (int)$rh['rejected_qty'] ?></td><td class="p-3"><?= htmlspecialchars($rh['status']) ?></td></tr><?php endforeach; ?></tbody></table></div>
    </div>

</div>

<script>
function syncQcQuantities(input) {
    const form = input.closest('form');
    const received = form.querySelector('[name="received_qty"]');
    const accepted = form.querySelector('[name="accepted_qty"]');
    const rejected = form.querySelector('[name="rejected_qty"]');
    const total = Math.max(0, parseInt(received.value || '0', 10));
    if (input === received) {
        accepted.value = Math.min(total, parseInt(accepted.value || '0', 10));
        rejected.value = total - parseInt(accepted.value || '0', 10);
    } else if (input === accepted) {
        accepted.value = Math.min(total, Math.max(0, parseInt(accepted.value || '0', 10)));
        rejected.value = total - parseInt(accepted.value || '0', 10);
    } else {
        rejected.value = Math.min(total, Math.max(0, parseInt(rejected.value || '0', 10)));
        accepted.value = total - parseInt(rejected.value || '0', 10);
    }
}
</script>
