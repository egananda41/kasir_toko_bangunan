<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('retur') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<form action="<?= site_url('retur/simpan') ?>" method="post" class="card card-clean">
    <?= csrf_field() ?>
    <div class="card-header bg-white fw-semibold py-3">Form Pengajuan Retur</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">No. Retur</label>
                <input type="text" name="return_no" class="form-control" value="<?= esc(old('return_no', $nextNo)) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tanggal</label>
                <input type="date" name="return_date" class="form-control" value="<?= esc(old('return_date', date('Y-m-d'))) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Jenis Retur</label>
                <select name="return_type" id="returnType" class="form-select">
                    <option value="sale">Retur Penjualan</option>
                    <?php if (has_role('admin')): ?>
                    <option value="purchase">Retur Pembelian</option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Penyelesaian</label>
                <select name="settlement_method" class="form-select">
                    <option value="cash">Pengembalian Tunai</option>
                    <option value="reduce_debt">Potong Utang/Piutang</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Referensi Transaksi Asal</label>
                <select name="reference_id" id="referenceId" class="form-select" required>
                    <option value="">-- Pilih Transaksi Asal --</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Alasan Retur</label>
                <input type="text" name="reason" class="form-control" placeholder="Jelaskan alasan pengembalian barang" required>
            </div>
        </div>

        <hr class="my-4">
        <h6 class="fw-semibold mb-2">Daftar Item Transaksi Asal</h6>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle small mb-0" id="returnItemsTable">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Satuan</th>
                        <th class="text-end">Sisa Bisa Diretur</th>
                        <th style="width:130px;">Qty Retur</th>
                        <th style="width:150px;">Kondisi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="5" class="text-center text-muted py-3">Pilih transaksi asal terlebih dahulu.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2">
        <a href="<?= site_url('retur') ?>" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Ajukan Retur</button>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sales = <?= json_encode($sales) ?>;
    const purchases = <?= json_encode($purchases) ?>;
    const returnType = document.getElementById('returnType');
    const referenceId = document.getElementById('referenceId');
    const tbody = document.querySelector('#returnItemsTable tbody');

    function populateRefs() {
        const isSale = returnType.value === 'sale';
        const list = isSale ? sales : purchases;
        referenceId.innerHTML = '<option value="">-- Pilih Transaksi Asal --</option>';
        list.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.id;
            const label = isSale ? item.invoice_no : item.purchase_no;
            opt.textContent = `${label} (Rp ${Math.round(item.total_amount).toLocaleString('id-ID')})`;
            referenceId.appendChild(opt);
        });
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Pilih transaksi asal terlebih dahulu.</td></tr>';
    }

    async function loadItems() {
        const id = referenceId.value;
        if (!id) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Pilih transaksi asal terlebih dahulu.</td></tr>';
            return;
        }
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Memuat item transaksi...</td></tr>';
        const res = await fetch(`<?= site_url('retur/transaksi-items') ?>?type=${encodeURIComponent(returnType.value)}&id=${encodeURIComponent(id)}`);
        const items = await res.json();

        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-3">Tidak ada item pada transaksi ini.</td></tr>';
            return;
        }

        tbody.innerHTML = items.map((item, idx) => `
            <tr>
                <td>
                    <code>${item.product_code}</code> ${item.product_name}
                    <input type="hidden" name="items[${idx}][reference_item_id]" value="${item.reference_item_id}">
                </td>
                <td>${item.unit_name}</td>
                <td class="text-end fw-semibold">${item.max_qty}</td>
                <td>
                    <input type="number" step="1" min="0" max="${item.max_qty}"
                           name="items[${idx}][qty]" class="form-control form-control-sm" value="0" ${item.max_qty <= 0 ? 'disabled' : ''}>
                </td>
                <td>
                    <select name="items[${idx}][item_condition]" class="form-select form-select-sm" ${item.max_qty <= 0 ? 'disabled' : ''}>
                        <option value="resellable">Layak Jual</option>
                        <option value="damaged">Rusak</option>
                    </select>
                </td>
            </tr>
        `).join('');
    }

    returnType.addEventListener('change', populateRefs);
    referenceId.addEventListener('change', loadItems);
    populateRefs();
});
</script>
<?= $this->endSection() ?>
