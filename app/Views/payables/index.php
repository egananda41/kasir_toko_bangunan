<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form method="get" class="d-flex flex-wrap gap-2 mb-3 filter-form">
    <select name="status" class="form-select form-select-sm" style="width:170px;">
        <option value="">Semua Status</option>
        <option value="unpaid" <?= $status === 'unpaid' ? 'selected' : '' ?>>Belum Lunas</option>
        <option value="partial" <?= $status === 'partial' ? 'selected' : '' ?>>Cicilan / Sebagian</option>
        <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Lunas</option>
    </select>
    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
</form>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. Pembelian</th>
                    <th>Pemasok</th>
                    <th class="text-end">Total Tagihan</th>
                    <th class="text-end">Terbayar</th>
                    <th class="text-end">Sisa</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payables)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data utang pemasok.</td></tr>
                <?php else: ?>
                    <?php foreach ($payables as $p): ?>
                    <?php $badge = match($p['status']) { 'paid' => 'bg-success', 'partial' => 'bg-info text-dark', 'void' => 'bg-secondary', default => 'bg-warning text-dark' }; ?>
                    <tr>
                        <td class="fw-medium"><?= esc($p['purchase_no']) ?></td>
                        <td><?= esc($p['supplier_name']) ?></td>
                        <td class="text-end"><?= format_rupiah($p['total_amount']) ?></td>
                        <td class="text-end text-success"><?= format_rupiah($p['paid_amount']) ?></td>
                        <td class="text-end fw-semibold text-danger"><?= format_rupiah($p['remaining_amount']) ?></td>
                        <td><?= $p['due_date'] ? esc(date('d/m/Y', strtotime($p['due_date']))) : '-' ?></td>
                        <td><span class="badge <?= $badge ?>"><?= ucfirst(esc($p['status'])) ?></span></td>
                        <td class="text-center"><a href="<?= site_url('utang/' . $p['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
