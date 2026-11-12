<div class="space-y-6">

    <!-- Header -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs text-slate-500 font-semibold mb-1">
                <span>Sales</span>
                <span>/</span>
                <span class="text-slate-800">Manajemen Pesanan</span>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">💼 Pesanan Penjualan (Sales Orders & Penawaran)</h1>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="document.getElementById('modalNewSO').classList.remove('hidden')" 
                    class="px-4 py-2 bg-[#714B67] hover:bg-[#593B52] text-white rounded-lg text-xs font-bold shadow-sm transition flex items-center space-x-1.5">
                <span>+ Buat Quotation</span>
            </button>
        </div>
    </div>

    <!-- Alert / Flash Message if any -->
    <?php if (!empty($_GET['error'])): ?>
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-900 text-xs font-bold flex items-center space-x-2">
            <span>❌</span>
            <span><?= htmlspecialchars($_GET['error']) ?></span>
        </div>
    <?php endif; ?>
    <?php if (!empty($_GET['success'])): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-900 text-xs font-bold flex items-center space-x-2">
            <span>✅</span>
            <span><?= htmlspecialchars($_GET['success']) ?></span>
        </div>
    <?php endif; ?>

    <!-- Quotations with conversion into a reserved Sales Order -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-amber-50 border-b border-amber-200 flex justify-between items-center">
            <h2 class="text-sm font-bold text-slate-800">Quotation · belum memesan atau mengunci stok</h2>
            <span class="text-xs text-slate-600">Credit limit dan Available stock diperiksa saat konfirmasi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead><tr class="bg-slate-100 text-slate-500 uppercase"><th class="py-3 px-4">Nomor</th><th class="py-3 px-4">Lead Sumber</th><th class="py-3 px-4">Pelanggan</th><th class="py-3 px-4">Lokasi</th><th class="py-3 px-4 text-right">Total</th><th class="py-3 px-4">Status</th><th class="py-3 px-4">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($quotations as $quote): ?>
                    <tr><td class="py-3 px-4 font-mono font-bold"><?= htmlspecialchars($quote['quote_number']) ?></td><td class="py-3 px-4"><?= htmlspecialchars($quote['lead_number'] ?? 'Manual') ?></td><td class="py-3 px-4"><?= htmlspecialchars($quote['customer_code'] . ' - ' . $quote['customer_name']) ?></td><td class="py-3 px-4"><?= htmlspecialchars($quote['location_code']) ?></td><td class="py-3 px-4 text-right font-mono font-bold"><?= App\Helpers::formatRupiah($quote['grand_total']) ?></td><td class="py-3 px-4"><?= strtoupper(htmlspecialchars($quote['status'])) ?></td><td class="py-3 px-4"><?php if ($quote['status'] === 'draft'): ?><form method="POST" action="?action=confirm_quotation"><input type="hidden" name="quotation_id" value="<?= (int)$quote['id'] ?>"><button class="px-3 py-1 bg-emerald-600 text-white rounded font-bold">Konfirmasi → SO</button></form><?php else: ?><span class="text-slate-400">SO dibuat / ditutup</span><?php endif; ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Sales Orders Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
            <h2 class="text-sm font-bold text-slate-800">Daftar Dokumen Penawaran & Sales Order</h2>
            <span class="text-xs text-slate-500 font-medium">Kebijakan Perusahaan: Diskon ≤ 10% • Pemeriksaan Batas Kredit</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-100/70 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-200">
                        <th class="py-3 px-4">Nomor SO</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Pelanggan</th>
                        <th class="py-3 px-4">Gudang Sumber</th>
                        <th class="py-3 px-4">Item & Qty</th>
                        <th class="py-3 px-4 text-right">Net Subtotal</th>
                        <th class="py-3 px-4 text-right">PPN 11%</th>
                        <th class="py-3 px-4 text-right">Total Tagihan</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-center">Aksi Operasional</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($salesOrders as $so): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-4 font-mono font-bold text-indigo-700"><?= htmlspecialchars($so['order_number']) ?></td>
                            <td class="py-3 px-4 text-slate-500"><?= htmlspecialchars($so['order_date']) ?></td>
                            <td class="py-3 px-4 font-bold text-slate-900">
                                <?= htmlspecialchars($so['customer_code']) ?> - <?= htmlspecialchars($so['customer_name']) ?>
                            </td>
                            <td class="py-3 px-4 font-mono text-purple-700 font-bold"><?= htmlspecialchars($so['location_code']) ?></td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-slate-800"><?= htmlspecialchars($so['product_sku'] ?? 'AIR-600') ?></span>
                                <span class="text-slate-500">(<?= (int)$so['ordered_qty'] ?> pcs)</span>
                            </td>
                            <td class="py-3 px-4 text-right font-mono text-slate-700"><?= App\Helpers::formatRupiah($so['subtotal']) ?></td>
                            <td class="py-3 px-4 text-right font-mono text-slate-500"><?= App\Helpers::formatRupiah($so['tax_amount']) ?></td>
                            <td class="py-3 px-4 text-right font-mono font-bold text-emerald-800"><?= App\Helpers::formatRupiah($so['grand_total']) ?></td>
                            <td class="py-3 px-4">
                                <?php if ($so['status'] === 'confirmed'): ?>
                                    <span class="px-2.5 py-1 rounded bg-blue-100 text-blue-800 font-bold text-[10px] uppercase">Confirmed (Reserved)</span>
                                <?php elseif ($so['status'] === 'done'): ?>
                                    <span class="px-2.5 py-1 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px] uppercase">Done (Terkirim)</span>
                                <?php elseif ($so['status'] === 'delivered_partial'): ?>
                                    <span class="px-2.5 py-1 rounded bg-indigo-100 text-indigo-800 font-bold text-[10px] uppercase">Delivery Partial</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 rounded bg-amber-100 text-amber-800 font-bold text-[10px] uppercase">Quotation</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <?php if ($so['status'] === 'draft' || $so['status'] === 'quotation'): ?>
                                    <span class="text-xs text-amber-700">Buat quotation baru untuk konfirmasi SO</span>
                                <?php elseif (in_array($so['status'], ['confirmed', 'delivered_partial'], true)): ?>
                                    <a href="?page=delivery&so_id=<?= $so['id'] ?>" class="px-3 py-1 bg-[#714B67] hover:bg-[#593B52] text-white rounded font-bold text-xs">Kirim Barang &rarr;</a>
                                <?php else: ?>
                                    <span class="text-slate-400 font-semibold">Terkirim Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal Form Buat SO Baru -->
<div id="modalNewSO" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl">
        <h3 class="text-base font-bold text-slate-900 mb-3">Buat Quotation Penjualan</h3>
        <p class="text-xs text-slate-500 mb-4">Quotation menyimpan harga dan pajak. Stok belum dicadangkan sampai Sales Order dikonfirmasi.</p>
        
        <form method="POST" action="?action=create_quotation" class="space-y-3">
            <input type="hidden" name="lead_id" value="<?= (int)$prefillLeadId ?>">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Pelanggan</label>
                <select name="partner_id" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (int)$prefillCustomer === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['code']) ?> - <?= htmlspecialchars($c['name']) ?> (Limit: <?= App\Helpers::formatRupiah($c['credit_limit']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Gudang Pengeluaran</label>
                <select name="location_id" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg">
                    <option value="1">WH-PKU (Gudang Pusat Pekanbaru)</option>
                </select>
            </div>
            <div class="space-y-2">
                <div class="flex items-center justify-between"><label class="block text-xs font-bold text-slate-700">Baris Produk (SKU harus unik)</label><button type="button" onclick="addQuotationLine()" class="text-xs font-bold text-indigo-700">+ Tambah baris</button></div>
                <div id="quotationLines">
                    <div class="quote-line grid grid-cols-12 gap-2 items-end">
                        <select name="product_ids[]" required class="col-span-6 px-3 py-2 text-xs border border-slate-300 rounded-lg"><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['sku'] . ' - ' . $p['name'] . ' (' . App\Helpers::formatRupiah($p['sales_price']) . ')') ?></option><?php endforeach; ?></select>
                        <input type="number" name="ordered_qtys[]" value="20" min="1" required aria-label="Kuantitas" class="col-span-2 px-3 py-2 text-xs border border-slate-300 rounded-lg">
                        <input type="number" name="discount_percents[]" value="0" min="0" max="10" step="0.01" aria-label="Diskon persen" class="col-span-2 px-3 py-2 text-xs border border-slate-300 rounded-lg">
                        <button type="button" onclick="this.closest('.quote-line').remove()" class="col-span-2 px-2 py-2 text-xs text-rose-700">Hapus</button>
                    </div>
                </div>
                <p class="text-[10px] text-slate-500">Kuantitas dan diskon per baris; maksimum diskon 10%.</p>
            </div>
            <template id="quotationLineTemplate"><div class="quote-line grid grid-cols-12 gap-2 items-end">
                <select name="product_ids[]" required class="col-span-6 px-3 py-2 text-xs border border-slate-300 rounded-lg"><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['sku'] . ' - ' . $p['name'] . ' (' . App\Helpers::formatRupiah($p['sales_price']) . ')') ?></option><?php endforeach; ?></select>
                <input type="number" name="ordered_qtys[]" value="1" min="1" required aria-label="Kuantitas" class="col-span-2 px-3 py-2 text-xs border border-slate-300 rounded-lg">
                <input type="number" name="discount_percents[]" value="0" min="0" max="10" step="0.01" aria-label="Diskon persen" class="col-span-2 px-3 py-2 text-xs border border-slate-300 rounded-lg">
                <button type="button" onclick="this.closest('.quote-line').remove()" class="col-span-2 px-2 py-2 text-xs text-rose-700">Hapus</button>
            </div></template>
            <div class="pt-4 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('modalNewSO').classList.add('hidden')" 
                        class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold">Batal</button>
                <button type="submit" class="px-5 py-2 bg-[#714B67] hover:bg-[#593B52] text-white rounded-lg text-xs font-bold shadow-md">
                    Simpan Quotation
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function addQuotationLine() { document.getElementById('quotationLines').appendChild(document.getElementById('quotationLineTemplate').content.cloneNode(true)); }
if (new URLSearchParams(location.search).get('new_quote') === '1') document.getElementById('modalNewSO').classList.remove('hidden');
</script>
