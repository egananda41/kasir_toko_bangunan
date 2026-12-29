<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('pembelian') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<form action="<?= site_url('pembelian/simpan') ?>" method="post">
    <?= csrf_field() ?>
    <div class="card card-clean mb-3">
        <div class="card-header bg-white fw-semibold py-3">Header Penerimaan Pembelian</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">No. Pembelian</label>
                    <input type="text" name="purchase_no" class="form-control" value="<?= esc(old('purchase_no', $nextNo)) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Tanggal</label>
                    <input type="date" name="purchase_date" class="form-control" value="<?= esc(old('purchase_date', date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Pemasok</label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">-- Pilih Pemasok --</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?= $sup['id'] ?>" <?= (string) old('supplier_id') === (string) $sup['id'] ? 'selected' : '' ?>><?= esc($sup['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Jenis Pembayaran</label>
                    <select name="payment_type" id="payType" class="form-select">
                        <option value="tunai" <?= old('payment_type') === 'tunai' ? 'selected' : '' ?>>Tunai</option>
                        <option value="kredit" <?= old('payment_type') === 'kredit' ? 'selected' : '' ?>>Kredit</option>
                    </select>
                </div>
                <div class="col-md-3 d-none" id="dueDateWrap">
                    <label class="form-label small fw-semibold">Jatuh Tempo</label>
                    <input type="date" name="due_date" class="form-control" value="<?= esc(old('due_date', date('Y-m-d', strtotime('+14 days')))) ?>">
                </div>
                <div class="col-md-3 d-none" id="paidWrap">
                    <label class="form-label small fw-semibold">
                        Uang Muka / DP
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Nominal yang langsung dibayar saat pembelian kredit. Sisa tagihan otomatis masuk ke Utang Pemasok."></i>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="hidden" name="paid_amount" id="purchPaidRaw" value="<?= (int) round((float) old('paid_amount', 0)) ?>">
                        <input type="text" inputmode="numeric" class="form-control text-end js-rupiah-input" data-target="purchPaidRaw" data-step="1000" value="<?= (int) round((float) old('paid_amount', 0)) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">
                        Diskon
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Potongan harga total faktur pembelian dari pemasok."></i>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="hidden" name="discount_amount" id="discountInput" value="<?= (int) round((float) old('discount_amount', 0)) ?>">
                        <input type="text" inputmode="numeric" id="discountDisplay" class="form-control text-end js-rupiah-input" data-target="discountInput" data-step="1000" value="<?= (int) round((float) old('discount_amount', 0)) ?>">
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <input type="text" name="notes" class="form-control" value="<?= esc(old('notes')) ?>" placeholder="Nomor surat jalan / keterangan tambahan">
                </div>
            </div>
        </div>
    </div>

    <div class="card card-clean">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Rincian Barang Diterima</span>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addRowBtn"><i class="bi bi-plus-lg me-1"></i>Tambah Baris</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0 small" id="itemsTable">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th style="width:180px;">Satuan</th>
                        <th style="width:110px;">Qty</th>
                        <th style="width:190px;">Harga Beli Satuan</th>
                        <th style="width:160px;" class="text-end">Subtotal</th>
                        <th style="width:60px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Grand Total</th>
                        <th class="text-end fs-6 text-primary" id="grandTotal">Rp 0</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2">
            <a href="<?= site_url('pembelian') ?>" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Pembelian</button>
        </div>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const productOpts = `<?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>" data-cost="<?= esc($p['avg_cost']) ?>" data-sell="<?= esc($p['sell_price'] ?? 0) ?>" data-units='<?= esc(json_encode($p['units']), 'attr') ?>'><?= esc($p['code'] . ' - ' . $p['name']) ?></option><?php endforeach; ?>`;
    const lowStockPrefill = <?= json_encode($lowStockPrefill ?? []) ?>;
    const tbody = document.querySelector('#itemsTable tbody');
    const payType = document.getElementById('payType');
    const dueDateWrap = document.getElementById('dueDateWrap');
    const paidWrap = document.getElementById('paidWrap');
    const discountInput = document.getElementById('discountInput');
    const discountDisplay = document.getElementById('discountDisplay');

    function toggleCreditFields() {
        const isCredit = payType.value === 'kredit';
        dueDateWrap.classList.toggle('d-none', !isCredit);
        paidWrap.classList.toggle('d-none', !isCredit);
    }
    payType.addEventListener('change', toggleCreditFields);
    toggleCreditFields();

    function rupiah(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function recalc() {
        let sum = 0;
        tbody.querySelectorAll('tr').forEach(tr => {
            const qty = parseFloat(tr.querySelector('.item-qty').value) || 0;
            const cost = parseFloat(tr.querySelector('.item-cost').value) || 0;
            const sub = qty * cost;
            tr.querySelector('.item-sub').textContent = rupiah(sub);
            sum += sub;

            // Cek margin tipis (harga beli per satuan dasar >= 90% harga jual)
            const prodOpt = tr.querySelector('.item-prod').selectedOptions[0];
            const unitOpt = tr.querySelector('.item-unit').selectedOptions[0];
            const warnEl = tr.querySelector('.margin-warn');
            if (prodOpt && prodOpt.value && warnEl) {
                const sellBase = parseFloat(prodOpt.dataset.sell) || 0;
                const factor = parseFloat(unitOpt?.dataset.factor) || 1;
                const costBase = cost / factor;
                if (sellBase > 0 && costBase >= sellBase) {
                    warnEl.textContent = `Rugi! Beli >= Jual (${rupiah(sellBase)})`;
                    warnEl.classList.remove('d-none');
                } else if (sellBase > 0 && costBase >= sellBase * 0.9) {
                    warnEl.textContent = `Margin tipis (<10% dari ${rupiah(sellBase)})`;
                    warnEl.classList.remove('d-none');
                } else {
                    warnEl.classList.add('d-none');
                }
            }
        });
        const disc = parseFloat(discountInput.value) || 0;
        document.getElementById('grandTotal').textContent = rupiah(Math.max(0, sum - disc));
    }

    function populateUnits(tr) {
        const prodSelect = tr.querySelector('.item-prod');
        const unitSelect = tr.querySelector('.item-unit');
        const costInput = tr.querySelector('.item-cost');
        const opt = prodSelect.selectedOptions[0];

        unitSelect.innerHTML = '';
        if (!opt || !opt.value) {
            unitSelect.innerHTML = '<option value="">-- Pilih Barang --</option>';
            return;
        }

        const units = JSON.parse(opt.dataset.units || '[]');
        units.forEach(u => {
            const o = document.createElement('option');
            o.value = u.unit_id;
            o.dataset.factor = u.conversion_factor;
            o.textContent = u.conversion_factor > 1
                ? `${u.unit_name} (=${u.conversion_factor})`
                : u.unit_name;
            unitSelect.appendChild(o);
        });

        const baseCost = parseFloat(opt.dataset.cost) || 0;
        costInput.value = Math.round(baseCost);
        recalc();
    }

    function addRow() {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="product_id[]" class="form-select form-select-sm item-prod" required><option value="">-- Pilih Barang --</option>${productOpts}</select></td>
            <td><select name="unit_id[]" class="form-select form-select-sm item-unit" required><option value="">-- Pilih Barang --</option></select></td>
            <td><input type="number" step="1" min="1" name="qty[]" class="form-control form-control-sm item-qty" value="1" required></td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">Rp</span>
                    <input type="number" step="any" min="0" name="unit_cost[]" class="form-control text-end item-cost" value="0" required>
                </div>
                <div class="text-danger fw-semibold d-none margin-warn mt-1" style="font-size:0.72rem;"></div>
            </td>
            <td class="text-end fw-semibold item-sub">Rp 0</td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-del"><i class="bi bi-trash"></i></button></td>
        `;
        tbody.appendChild(tr);
    }

    document.getElementById('addRowBtn').addEventListener('click', addRow);
    discountDisplay.addEventListener('input', recalc);
    discountDisplay.addEventListener('keydown', () => setTimeout(recalc, 0));
    tbody.addEventListener('input', recalc);
    tbody.addEventListener('change', e => {
        if (e.target.classList.contains('item-prod')) {
            populateUnits(e.target.closest('tr'));
        } else if (e.target.classList.contains('item-unit')) {
            const tr = e.target.closest('tr');
            const prodOpt = tr.querySelector('.item-prod').selectedOptions[0];
            const unitOpt = e.target.selectedOptions[0];
            if (prodOpt && unitOpt) {
                const baseCost = parseFloat(prodOpt.dataset.cost) || 0;
                const factor = parseFloat(unitOpt.dataset.factor) || 1;
                tr.querySelector('.item-cost').value = Math.round(baseCost * factor * 100) / 100;
                recalc();
            }
        }
    });
    tbody.addEventListener('click', e => {
        if (e.target.closest('.btn-del')) {
            e.target.closest('tr').remove();
            recalc();
        }
    });

    if (Array.isArray(lowStockPrefill) && lowStockPrefill.length > 0) {
        lowStockPrefill.forEach(item => {
            addRow();
            const tr = tbody.lastElementChild;
            tr.querySelector('.item-prod').value = String(item.product_id);
            populateUnits(tr);
            tr.querySelector('.item-qty').value = String(item.qty);
        });
        recalc();
    } else {
        addRow();
    }
});
</script>
<?= $this->endSection() ?>
