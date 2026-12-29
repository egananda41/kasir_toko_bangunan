<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2 filter-form">
        <?= $this->include('partials/date_range_input') ?>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
    </form>
    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print"><i class="bi bi-printer me-1"></i>Cetak</button>
</div>

<div class="card card-clean">
    <div class="card-header bg-white fw-semibold py-2">Laporan Pembelian (<?= esc($startDate) ?> s/d <?= esc($endDate) ?>)</div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0 small">
            <thead><tr><th>No. Pembelian</th><th>Tanggal</th><th>Pemasok</th><th>Jenis</th><th class="text-end">Total</th></tr></thead>
            <tbody>
                <?php if (empty($purchases)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada transaksi pembelian sah pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($purchases as $p): ?>
                    <tr>
                        <td><?= esc($p['purchase_no']) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($p['purchase_date']))) ?></td>
                        <td><?= esc($p['supplier_name']) ?></td>
                        <td><?= ucfirst(esc($p['payment_type'])) ?></td>
                        <td class="text-end fw-semibold"><?= format_rupiah($p['total_amount']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot><tr><th colspan="4" class="text-end">Total Pembelian</th><th class="text-end text-primary"><?= format_rupiah($totalPurchases) ?></th></tr></tfoot>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
