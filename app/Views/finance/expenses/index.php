<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2 filter-form">
        <?= $this->include('partials/date_range_input') ?>
        <select name="expense_category_id" class="form-select form-select-sm" style="width:200px;">
            <option value="">Semua Kategori Biaya</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>><?= esc($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
    </form>

    <?php if (has_role('admin')): ?>
    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
        <i class="bi bi-plus-lg me-1"></i>Catat Biaya Operasional
    </button>
    <?php endif; ?>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. Biaya</th>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Keterangan</th>
                    <th>Status Bayar</th>
                    <th class="text-end">Nominal</th>
                    <th>Dicatat Oleh</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($expenses)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada biaya operasional pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($expenses as $e): ?>
                    <tr>
                        <td class="fw-medium"><?= esc($e['expense_no']) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($e['expense_date']))) ?></td>
                        <td><?= esc($e['category_name']) ?></td>
                        <td><?= esc($e['description'] ?? '-') ?></td>
                        <td><span class="badge <?= $e['payment_status'] === 'paid' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= $e['payment_status'] === 'paid' ? 'Lunas' : 'Terutang' ?></span></td>
                        <td class="text-end fw-semibold"><?= format_rupiah($e['amount']) ?></td>
                        <td><?= esc($e['user_name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr><th colspan="5" class="text-end">Total Biaya Operasional</th><th class="text-end text-danger fs-6"><?= format_rupiah($totalExpense) ?></th><th></th></tr>
            </tfoot>
        </table>
    </div>
</div>

<?php if (has_role('admin')): ?>
<div class="modal fade" id="addExpenseModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= site_url('keuangan/biaya/simpan') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Catat Biaya Operasional</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal</label>
                    <input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kategori Biaya</label>
                    <select name="expense_category_id" class="form-select" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= esc($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">
                        Nominal Biaya
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Jumlah biaya operasional yang dikeluarkan (langsung mengurangi Laba Sebelum Pajak)."></i>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="hidden" name="amount" id="expAmtRaw" value="0">
                        <input type="text" inputmode="numeric" class="form-control text-end fw-semibold js-rupiah-input"
                               data-target="expAmtRaw" data-step="1000" value="0" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Status Pembayaran</label>
                    <select name="payment_status" class="form-select">
                        <option value="paid">Tunai / Lunas</option>
                        <option value="unpaid">Belum Dibayar (Kewajiban)</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea name="description" class="form-control" rows="2" required></textarea>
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
