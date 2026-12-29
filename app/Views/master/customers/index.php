<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="text-muted mb-0">Daftar pelanggan dan batas kredit</h6>
    <?php if (has_role('admin')): ?>
    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
        <i class="bi bi-plus-lg me-1"></i>Tambah Pelanggan
    </button>
    <?php endif; ?>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Pelanggan</th>
                    <th>Tipe</th>
                    <th class="text-end">Diskon</th>
                    <th>Telepon</th>
                    <th>Alamat</th>
                    <th class="text-end">Limit Kredit</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data pelanggan.</td></tr>
                <?php else: ?>
                    <?php foreach ($customers as $cus): ?>
                    <tr>
                        <td><code><?= esc($cus['code']) ?></code></td>
                        <td class="fw-medium"><?= esc($cus['name']) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= ucfirst(esc($cus['customer_type'] ?? 'umum')) ?></span></td>
                        <td class="text-end"><?= (float) ($cus['discount_percent'] ?? 0) > 0 ? (float) $cus['discount_percent'] . '%' : '-' ?></td>
                        <td><?= esc($cus['phone'] ?? '-') ?></td>
                        <td><?= esc($cus['address'] ?? '-') ?></td>
                        <td class="text-end"><?= format_rupiah($cus['credit_limit']) ?></td>
                        <td><span class="badge <?= (int) $cus['is_active'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $cus['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (has_role('admin')): ?>
<div class="modal fade" id="addCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= site_url('master/pelanggan/simpan') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Tambah Pelanggan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kode Pelanggan</label>
                    <input type="text" name="code" class="form-control" value="<?= esc(old('code', $nextCode ?? '')) ?>" placeholder="Otomatis jika dikosongkan">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Pelanggan</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tipe Pelanggan</label>
                        <select name="customer_type" class="form-select">
                            <option value="reguler">Reguler</option>
                            <option value="kontraktor">Kontraktor / Proyek</option>
                            <option value="grosir">Grosir</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Diskon Khusus (%)</label>
                        <input type="number" step="0.5" min="0" max="50" name="discount_percent" class="form-control text-end" value="0">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Telepon</label>
                    <input type="text" name="phone" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">
                        Limit Kredit
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Batas maksimal total piutang yang diperbolehkan untuk pelanggan ini. Isi 0 jika tanpa batas."></i>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="hidden" name="credit_limit" id="custLimitRaw" value="0">
                        <input type="text" inputmode="numeric" class="form-control text-end fw-semibold js-rupiah-input"
                               data-target="custLimitRaw" data-step="1000" value="0">
                    </div>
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
