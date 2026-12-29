<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form method="get" class="d-flex flex-wrap gap-2 mb-3 filter-form">
    <select name="product_id" class="form-select form-select-sm" style="width:240px;">
        <option value="">Semua Barang</option>
        <?php foreach ($products as $p): ?>
            <option value="<?= $p['id'] ?>" <?= $productId === (int) $p['id'] ? 'selected' : '' ?>><?= esc($p['code'] . ' - ' . $p['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <?= $this->include('partials/date_range_input') ?>
    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
</form>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Barang</th>
                    <th>Jenis Mutasi</th>
                    <th>Arah</th>
                    <th>No. Ref</th>
                    <th class="text-end">Qty</th>
                    <?php if (has_role(['pemilik', 'admin'])): ?>
                    <th class="text-end">Biaya Satuan</th>
                    <?php endif; ?>
                    <th class="text-end">Saldo Qty</th>
                    <?php if (has_role(['pemilik', 'admin'])): ?>
                    <th class="text-end">Saldo Nilai</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($movements)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada mutasi stok pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($movements as $m): ?>
                    <tr>
                        <td><?= esc(date('d/m/Y H:i', strtotime($m['movement_date']))) ?></td>
                        <td><code><?= esc($m['product_code']) ?></code> <?= esc($m['product_name']) ?></td>
                        <td><?= esc(ucwords(str_replace('_', ' ', $m['movement_type']))) ?></td>
                        <td><span class="badge <?= $m['direction'] === 'in' ? 'bg-success' : 'bg-danger' ?>"><?= $m['direction'] === 'in' ? 'Masuk' : 'Keluar' ?></span></td>
                        <td><?= esc($m['reference_no'] ?? '-') ?></td>
                        <td class="text-end"><?= format_qty($m['qty_change']) ?> <?= esc($m['unit_name']) ?></td>
                        <?php if (has_role(['pemilik', 'admin'])): ?>
                        <td class="text-end"><?= format_rupiah($m['unit_cost']) ?></td>
                        <?php endif; ?>
                        <td class="text-end fw-semibold"><?= format_qty($m['balance_qty']) ?></td>
                        <?php if (has_role(['pemilik', 'admin'])): ?>
                        <td class="text-end"><?= format_rupiah($m['balance_value']) ?></td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
