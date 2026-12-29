<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2 filter-form">
        <?= $this->include('partials/date_range_input') ?>
        <select name="payment_type" class="form-select form-select-sm" style="width:130px;">
            <option value="">Semua Jenis</option>
            <option value="tunai" <?= $payType === 'tunai' ? 'selected' : '' ?>>Tunai</option>
            <option value="kredit" <?= $payType === 'kredit' ? 'selected' : '' ?>>Kredit</option>
        </select>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
    </form>
    <?php if (has_role('kasir')): ?>
    <a href="<?= site_url('pos') ?>" class="btn btn-sm btn-success"><i class="bi bi-cart-plus me-1"></i>Transaksi Baru</a>
    <?php endif; ?>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. Nota</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Kasir</th>
                    <th>Jenis</th>
                    <th class="text-end">Total</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($sales)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi penjualan pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($sales as $s): ?>
                    <tr>
                        <td class="fw-medium"><?= esc($s['invoice_no']) ?></td>
                        <td><?= esc(date('d/m/Y H:i', strtotime($s['sale_date']))) ?></td>
                        <td><?= esc($s['customer_name'] ?? 'Pelanggan Umum') ?></td>
                        <td><?= esc($s['cashier_name']) ?></td>
                        <td><span class="badge <?= $s['payment_type'] === 'tunai' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= ucfirst(esc($s['payment_type'])) ?></span></td>
                        <td class="text-end fw-semibold"><?= format_rupiah($s['total_amount']) ?></td>
                        <td><span class="badge bg-secondary"><?= strtoupper(esc($s['status'])) ?></span></td>
                        <td class="text-center">
                            <a href="<?= site_url('penjualan/' . $s['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            <a href="<?= site_url('penjualan/' . $s['id'] . '/nota') ?>" class="btn btn-sm btn-outline-secondary" target="_blank"><i class="bi bi-printer"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
