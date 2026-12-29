<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="text-muted mb-0">Daftar pemasok barang bangunan</h6>
    <?php if (has_role('admin')): ?>
    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
        <i class="bi bi-plus-lg me-1"></i>Tambah Pemasok
    </button>
    <?php endif; ?>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Pemasok</th>
                    <th>Telepon</th>
                    <th>Email</th>
                    <th>Alamat</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($suppliers)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data pemasok.</td></tr>
                <?php else: ?>
                    <?php foreach ($suppliers as $sup): ?>
                    <tr>
                        <td><code><?= esc($sup['code']) ?></code></td>
                        <td class="fw-medium"><?= esc($sup['name']) ?></td>
                        <td><?= esc($sup['phone'] ?? '-') ?></td>
                        <td><?= esc($sup['email'] ?? '-') ?></td>
                        <td><?= esc($sup['address'] ?? '-') ?></td>
                        <td><span class="badge <?= (int) $sup['is_active'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $sup['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (has_role('admin')): ?>
<div class="modal fade" id="addSupplierModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= site_url('master/pemasok/simpan') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Tambah Pemasok</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kode Pemasok</label>
                    <input type="text" name="code" class="form-control" value="<?= esc(old('code', $nextCode ?? '')) ?>" placeholder="Otomatis jika dikosongkan">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Pemasok</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Telepon</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Alamat</label>
                    <textarea name="address" class="form-control" rows="2"></textarea>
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
