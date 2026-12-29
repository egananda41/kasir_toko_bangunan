<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2 filter-form">
        <?= $this->include('partials/date_range_input') ?>
        <select name="category" class="form-select form-select-sm" style="width:180px;">
            <option value="">Semua Kategori</option>
            <?php foreach (['sale','purchase','receivable_payment','payable_payment','expense','sales_return','purchase_return','capital','prive','adjustment'] as $cat): ?>
                <option value="<?= $cat ?>" <?= $category === $cat ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $cat))) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($accounts)): ?>
        <select name="cash_account_id" class="form-select form-select-sm" style="width:170px;">
            <option value="">Semua Akun Kas</option>
            <?php foreach ($accounts as $acc): ?>
                <option value="<?= (int) $acc['id'] ?>" <?= ($cashAccountId ?? 0) === (int) $acc['id'] ? 'selected' : '' ?>><?= esc($acc['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
    </form>

    <?php if (has_role('admin')): ?>
    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addCashModal">
        <i class="bi bi-plus-lg me-1"></i>Entri Kas Manual
    </button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card kpi-card kpi-success"><div class="card-body"><div class="kpi-label">Total Kas Masuk</div><div class="kpi-value mt-1"><?= format_rupiah($totalIn) ?></div></div></div></div>
    <div class="col-md-4"><div class="card kpi-card kpi-danger"><div class="card-body"><div class="kpi-label">Total Kas Keluar</div><div class="kpi-value mt-1"><?= format_rupiah($totalOut) ?></div></div></div></div>
    <div class="col-md-4"><div class="card kpi-card"><div class="card-body"><div class="kpi-label">Saldo Kas Periode</div><div class="kpi-value mt-1"><?= format_rupiah($balance) ?></div></div></div></div>
</div>

<?php if (!empty($accounts)): ?>
<div class="row g-3 mb-3">
    <?php foreach ($accounts as $acc): ?>
    <div class="col-md-4">
        <div class="card card-clean">
            <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted"><?= esc($acc['name']) ?></div>
                    <div class="fw-bold text-primary"><?= format_rupiah($acc['balance']) ?></div>
                </div>
                <span class="badge bg-light text-dark border text-uppercase"><?= esc($acc['account_type']) ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="alert alert-info small py-2">
    <i class="bi bi-info-circle me-1"></i>Setoran <strong>Modal</strong> dan penarikan <strong>Prive Pemilik</strong> dicatat di Buku Kas dan <strong>dipisahkan dari pendapatan maupun biaya pada Laporan Laba Rugi</strong>.
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. Entri</th>
                    <th>Tanggal</th>
                    <th>Akun Kas</th>
                    <th>Kategori</th>
                    <th>Arus</th>
                    <th>Keterangan</th>
                    <th class="text-end">Nominal</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($entries)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada entri buku kas pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($entries as $e): ?>
                    <tr>
                        <td class="fw-medium"><?= esc($e['entry_no']) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($e['entry_date']))) ?></td>
                        <td><?= esc($e['account_name'] ?? 'Kas Laci (Tunai)') ?></td>
                        <td><?= esc(ucwords(str_replace('_', ' ', $e['category']))) ?></td>
                        <td><span class="badge <?= $e['entry_type'] === 'in' ? 'bg-success' : 'bg-danger' ?>"><?= $e['entry_type'] === 'in' ? 'Masuk' : 'Keluar' ?></span></td>
                        <td><?= esc($e['description'] ?? '-') ?></td>
                        <td class="text-end fw-semibold"><?= format_rupiah($e['amount']) ?></td>
                        <td><?= esc($e['user_name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (has_role('admin')): ?>
<div class="modal fade" id="addCashModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="<?= site_url('keuangan/kas/simpan') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Entri Kas Manual</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal</label>
                    <input type="date" name="entry_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="category" class="form-select" required>
                        <option value="capital">Setoran Modal Pemilik (Kas Masuk)</option>
                        <option value="prive">Prive / Penarikan Pemilik (Kas Keluar)</option>
                        <option value="adjustment">Penyesuaian Kas</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Arah Kas</label>
                    <select name="entry_type" class="form-select" required>
                        <option value="in">Kas Masuk</option>
                        <option value="out">Kas Keluar</option>
                    </select>
                </div>
                <?php if (!empty($accounts)): ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Akun Kas / Rekening</label>
                    <select name="cash_account_id" class="form-select">
                        <?php foreach ($accounts as $acc): ?>
                            <option value="<?= (int) $acc['id'] ?>"><?= esc($acc['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">
                        Nominal
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Masukkan jumlah uang kas masuk atau keluar (kelipatan Rp 1.000 dengan panah atas/bawah)."></i>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="hidden" name="amount" id="cashAmtRaw" value="0">
                        <input type="text" inputmode="numeric" class="form-control text-end fw-semibold js-rupiah-input"
                               data-target="cashAmtRaw" data-step="1000" value="0" required>
                    </div>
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
