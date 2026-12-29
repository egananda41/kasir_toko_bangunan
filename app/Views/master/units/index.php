<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="text-muted mb-0">Daftar satuan barang (dasar maupun konversi)</h6>
    <?php if (has_role('admin')): ?>
    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addUnitModal">
        <i class="bi bi-plus-lg me-1"></i>Tambah Satuan
    </button>
    <?php endif; ?>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th style="width:160px;">Kode</th>
                    <th>Nama Satuan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($units)): ?>
                    <tr><td colspan="2" class="text-center text-muted py-4">Belum ada data satuan.</td></tr>
                <?php else: ?>
                    <?php foreach ($units as $unit): ?>
                    <tr>
                        <td><code><?= esc($unit['code']) ?></code></td>
                        <td class="fw-medium"><?= esc($unit['name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (has_role('admin')): ?>
<div class="modal fade" id="addUnitModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= site_url('master/satuan/simpan') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Tambah Satuan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kode Satuan</label>
                    <input type="text" name="code" class="form-control" placeholder="Otomatis dari nama jika dikosongkan">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Nama Satuan</label>
                    <input type="text" name="name" class="form-control" required placeholder="mis. Meter, Lembar, Roll">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
