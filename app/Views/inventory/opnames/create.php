<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('persediaan/opname') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<form action="<?= site_url('persediaan/opname/simpan') ?>" method="post" class="card card-clean">
    <?= csrf_field() ?>
    <div class="card-header bg-white py-3 fw-semibold">Form Stok Opname Baru</div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">No. Opname</label>
                <input type="text" name="opname_no" class="form-control" value="<?= esc($nextNo) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Tanggal Opname</label>
                <input type="date" name="opname_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Catatan</label>
                <input type="text" name="notes" class="form-control" placeholder="Keterangan pemeriksaan fisik">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle small mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th class="text-end" style="width:130px;">Stok Sistem</th>
                        <th style="width:150px;">Stok Fisik</th>
                        <th class="text-end" style="width:120px;">Selisih</th>
                        <th style="width:240px;">Alasan Selisih</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $i => $p): ?>
                    <tr>
                        <td><code><?= esc($p['code']) ?></code><input type="hidden" name="items[<?= $i ?>][product_id]" value="<?= $p['id'] ?>"></td>
                        <td><?= esc($p['name']) ?> <span class="text-muted">(<?= esc($p['unit_name']) ?>)</span></td>
                        <td class="text-end"><?= format_qty($p['stock_qty']) ?><input type="hidden" class="sys-qty" value="<?= (float) $p['stock_qty'] ?>"></td>
                        <td><input type="number" step="1" min="0" name="items[<?= $i ?>][physical_qty]" class="form-control form-control-sm phy-qty" value="<?= (float) $p['stock_qty'] ?>"></td>
                        <td class="text-end fw-semibold diff-qty">0</td>
                        <td><input type="text" name="items[<?= $i ?>][reason]" class="form-control form-control-sm" placeholder="Opsional"></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2">
        <a href="<?= site_url('persediaan/opname') ?>" class="btn btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Pengajuan Opname</button>
    </div>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('input', function (e) {
    if (e.target.classList.contains('phy-qty')) {
        const tr = e.target.closest('tr');
        const sys = parseFloat(tr.querySelector('.sys-qty').value) || 0;
        const phy = parseFloat(e.target.value) || 0;
        const diff = phy - sys;
        const cell = tr.querySelector('.diff-qty');
        cell.textContent = diff > 0 ? '+' + diff : String(diff);
        cell.classList.toggle('text-danger', diff < 0);
        cell.classList.toggle('text-success', diff > 0);
    }
});
</script>
<?= $this->endSection() ?>
