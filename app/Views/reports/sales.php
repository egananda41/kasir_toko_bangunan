<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2 filter-form">
        <?= $this->include('partials/date_range_input') ?>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
    </form>
    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print"><i class="bi bi-printer me-1"></i>Cetak</button>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card kpi-card"><div class="card-body py-2"><div class="kpi-label">Penjualan Bruto</div><div class="kpi-value fs-6"><?= format_rupiah($grossSales) ?></div></div></div></div>
    <div class="col-md-3"><div class="card kpi-card kpi-warning"><div class="card-body py-2"><div class="kpi-label">Diskon</div><div class="kpi-value fs-6"><?= format_rupiah($discounts) ?></div></div></div></div>
    <div class="col-md-3"><div class="card kpi-card kpi-danger"><div class="card-body py-2"><div class="kpi-label">Retur Penjualan</div><div class="kpi-value fs-6"><?= format_rupiah($returns) ?></div></div></div></div>
    <div class="col-md-3"><div class="card kpi-card kpi-success"><div class="card-body py-2"><div class="kpi-label">Penjualan Bersih</div><div class="kpi-value fs-6"><?= format_rupiah($netSales) ?></div></div></div></div>
</div>

<div class="card card-clean">
    <div class="card-header bg-white fw-semibold py-2">Rincian Transaksi Penjualan (<?= esc($startDate) ?> s/d <?= esc($endDate) ?>)</div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0 small">
            <thead><tr><th>No. Nota</th><th>Tanggal</th><th>Pelanggan</th><th>Jenis</th><th class="text-end">Subtotal</th><th class="text-end">Diskon</th><th class="text-end">Total</th></tr></thead>
            <tbody>
                <?php if (empty($sales)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada transaksi penjualan sah pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($sales as $s): ?>
                    <tr>
                        <td><?= esc($s['invoice_no']) ?></td>
                        <td><?= esc(date('d/m/Y H:i', strtotime($s['sale_date']))) ?></td>
                        <td><?= esc($s['customer_name'] ?? 'Pelanggan Umum') ?></td>
                        <td><?= ucfirst(esc($s['payment_type'])) ?></td>
                        <td class="text-end"><?= format_rupiah($s['subtotal']) ?></td>
                        <td class="text-end"><?= format_rupiah($s['discount_amount']) ?></td>
                        <td class="text-end fw-semibold"><?= format_rupiah($s['total_amount']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
