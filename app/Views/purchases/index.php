<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2 filter-form">
        <?= $this->include('partials/date_range_input') ?>
        <select name="supplier_id" class="form-select form-select-sm" style="width:170px;">
            <option value="">Semua Pemasok</option>
            <?php foreach ($suppliers as $sup): ?>
                <option value="<?= $sup['id'] ?>" <?= $supplierId === (int) $sup['id'] ? 'selected' : '' ?>><?= esc($sup['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="payment_type" class="form-select form-select-sm" style="width:120px;">
            <option value="">Semua Jenis</option>
            <option value="tunai" <?= $payType === 'tunai' ? 'selected' : '' ?>>Tunai</option>
            <option value="kredit" <?= $payType === 'kredit' ? 'selected' : '' ?>>Kredit</option>
        </select>
        <select name="status" class="form-select form-select-sm" style="width:120px;">
            <option value="">Semua Status</option>
            <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
            <option value="posted" <?= $status === 'posted' ? 'selected' : '' ?>>Posted</option>
            <option value="void" <?= $status === 'void' ? 'selected' : '' ?>>Void</option>
        </select>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
    </form>

    <?php if (has_role('admin')): ?>
    <a href="<?= site_url('pembelian/tambah') ?>" class="btn btn-sm btn-success">
        <i class="bi bi-plus-lg me-1"></i>Tambah Pembelian
    </a>
    <?php endif; ?>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. Pembelian</th>
                    <th>Tanggal</th>
                    <th>Pemasok</th>
                    <th>Pembayaran</th>
                    <th class="text-end">Total</th>
                    <th>Status</th>
                    <th>Dicatat Oleh</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($purchases)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi pembelian pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($purchases as $p): ?>
                    <tr>
                        <td class="fw-medium"><?= esc($p['purchase_no']) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($p['purchase_date']))) ?></td>
                        <td><?= esc($p['supplier_name']) ?></td>
                        <td><span class="badge <?= $p['payment_type'] === 'tunai' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= ucfirst(esc($p['payment_type'])) ?></span></td>
                        <td class="text-end fw-semibold"><?= format_rupiah($p['total_amount']) ?></td>
                        <td><span class="badge bg-secondary"><?= strtoupper(esc($p['status'])) ?></span></td>
                        <td><?= esc($p['creator_name']) ?></td>
                        <td class="text-center">
                            <a href="<?= site_url('pembelian/' . $p['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
