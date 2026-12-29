<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Filter Bar (Figma: Filter periode + Cetak) -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" action="<?= site_url('dashboard') ?>" class="d-flex flex-wrap align-items-center gap-2 filter-form">
        <?= $this->include('partials/date_range_input') ?>
        <button type="submit" class="btn btn-primary btn-sm px-3" style="height:36px;border-radius:8px;">
            <i class="bi bi-funnel me-1"></i>Terapkan
        </button>
    </form>

    <div class="d-flex gap-2 no-print">
        <?php if (has_role('kasir')): ?>
            <a href="<?= site_url('pos') ?>" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1" style="height:36px;border-radius:8px;">
                <i class="bi bi-cart-plus"></i> Transaksi Baru
            </a>
        <?php else: ?>
            <button type="button" onclick="window.print()" class="btn btn-outline-primary btn-sm px-3 d-inline-flex align-items-center gap-1" style="height:36px;border-radius:8px;">
                <i class="bi bi-printer"></i> Cetak Ringkasan
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Pending Approval Banner (Pemilik) -->
<?php if (has_role('pemilik') && (($pendingReturns ?? 0) > 0 || ($pendingOpnames ?? 0) > 0)): ?>
<div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 mb-3 rounded-3">
    <div class="small">
        <i class="bi bi-bell-fill me-1"></i>
        Persetujuan menunggu:
        <?php if ($pendingReturns > 0): ?><strong><?= $pendingReturns ?> Retur</strong><?php endif; ?>
        <?php if ($pendingReturns > 0 && $pendingOpnames > 0): ?> &amp; <?php endif; ?>
        <?php if ($pendingOpnames > 0): ?><strong><?= $pendingOpnames ?> Stok Opname</strong><?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <?php if ($pendingReturns > 0): ?><a href="<?= site_url('retur') ?>" class="btn btn-sm btn-warning">Cek Retur</a><?php endif; ?>
        <?php if ($pendingOpnames > 0): ?><a href="<?= site_url('persediaan/opname') ?>" class="btn btn-sm btn-warning">Cek Opname</a><?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Pengingat Jatuh Tempo Utang / Piutang -->
<?php if (!has_role('kasir') && (!empty($dueReceivables) || !empty($duePayables))): ?>
<div class="alert alert-danger bg-danger bg-opacity-10 border-danger border-opacity-25 text-dark py-2 mb-3 rounded-3 small">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <i class="bi bi-calendar-exclamation text-danger me-1"></i>
            <strong>Pengingat Jatuh Tempo (&le; 7 hari):</strong>
            <?php if (!empty($dueReceivables)): ?>
                <span class="ms-1"><?= count($dueReceivables) ?> Piutang Pelanggan</span>
            <?php endif; ?>
            <?php if (!empty($dueReceivables) && !empty($duePayables)): ?> &bull; <?php endif; ?>
            <?php if (!empty($duePayables)): ?>
                <span class="ms-1"><?= count($duePayables) ?> Utang Pemasok</span>
            <?php endif; ?>
        </div>
        <div class="d-flex gap-2">
            <?php if (!empty($dueReceivables)): ?><a href="<?= site_url('piutang?status=unpaid') ?>" class="btn btn-sm btn-outline-danger py-0 px-2">Cek Piutang</a><?php endif; ?>
            <?php if (!empty($duePayables)): ?><a href="<?= site_url('utang?status=unpaid') ?>" class="btn btn-sm btn-outline-danger py-0 px-2">Cek Utang</a><?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Figma KPI Cards (Pastel Circular Icons) -->
<?php if (has_role('kasir')): ?>
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card kpi-card kpi-purple h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon-circle"><i class="bi bi-cart3"></i></div>
                <div>
                    <div class="kpi-label">Transaksi Hari Ini</div>
                    <div class="kpi-value"><?= number_format($salesCountToday) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card kpi-card kpi-blue h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon-circle"><i class="bi bi-cash-coin"></i></div>
                <div>
                    <div class="kpi-label">Penjualan Hari Ini</div>
                    <div class="kpi-value"><?= format_rupiah($salesToday) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card kpi-card kpi-red h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon-circle"><i class="bi bi-exclamation-triangle"></i></div>
                <div>
                    <div class="kpi-label">Barang Stok Menipis</div>
                    <div class="kpi-value"><?= count($lowStockProducts) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card kpi-purple h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon-circle"><i class="bi bi-cart3"></i></div>
                <div>
                    <div class="kpi-label">Total Transaksi</div>
                    <div class="kpi-value"><?= number_format($salesCountPeriod ?? 0) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card kpi-blue h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon-circle"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <div class="kpi-label">Total Penjualan</div>
                    <div class="kpi-value"><?= format_rupiah($salesTotal) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card kpi-red h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon-circle"><i class="bi bi-bag-dash"></i></div>
                <div>
                    <div class="kpi-label">Total Pembelian</div>
                    <div class="kpi-value"><?= format_rupiah($purchasesTotal) ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card kpi-green h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="kpi-icon-circle"><i class="bi bi-boxes"></i></div>
                <div>
                    <div class="kpi-label">Nilai Persediaan</div>
                    <div class="kpi-value"><?= format_rupiah($inventoryValue) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Charts (Figma Laporan Layout: Line Chart + Doughnut + Bar Comparison) -->
<div class="card card-clean mb-3">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Pendapatan / Penjualan Harian</span>
        <span class="text-muted small"><?= esc($startDate) ?> s/d <?= esc($endDate) ?></span>
    </div>
    <div class="card-body">
        <div style="position:relative;height:250px;">
            <canvas id="trendChart"></canvas>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-clean h-100">
            <div class="card-header bg-white py-3">
                <span class="fw-semibold">5 Barang Terlaris</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <?php if (empty($topProducts)): ?>
                    <div class="text-center text-muted small py-4">
                        <i class="bi bi-pie-chart fs-2 d-block mb-1 opacity-50"></i>
                        Belum ada data penjualan pada periode ini.
                    </div>
                <?php else: ?>
                    <div style="position:relative;height:230px;width:100%;">
                        <canvas id="topProductsChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-clean h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><?= has_role('kasir') ? 'Pintasan Cepat Kasir' : 'Penjualan vs Pembelian' ?></span>
                <?php if (!has_role('kasir')): ?>
                <span class="small text-muted">Piutang: <strong><?= format_rupiah($receivableBalance) ?></strong> | Utang: <strong><?= format_rupiah($payableBalance) ?></strong></span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (has_role('kasir')): ?>
                <div class="row g-2">
                    <div class="col-6"><a href="<?= site_url('pos') ?>" class="quick-action"><div class="qa-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-cart3"></i></div><div><div class="fw-semibold small">Buka Kasir</div><div class="text-muted" style="font-size:0.72rem;">Transaksi POS</div></div></a></div>
                    <div class="col-6"><a href="<?= site_url('piutang') ?>" class="quick-action"><div class="qa-icon bg-success bg-opacity-10 text-success"><i class="bi bi-wallet2"></i></div><div><div class="fw-semibold small">Bayar Piutang</div><div class="text-muted" style="font-size:0.72rem;">Terima pelunasan</div></div></a></div>
                    <div class="col-6"><a href="<?= site_url('persediaan/stok') ?>" class="quick-action"><div class="qa-icon bg-info bg-opacity-10 text-info"><i class="bi bi-boxes"></i></div><div><div class="fw-semibold small">Cek Stok</div><div class="text-muted" style="font-size:0.72rem;">Ketersediaan</div></div></a></div>
                    <div class="col-6"><a href="<?= site_url('retur/tambah') ?>" class="quick-action"><div class="qa-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-arrow-return-left"></i></div><div><div class="fw-semibold small">Ajukan Retur</div><div class="text-muted" style="font-size:0.72rem;">Pengembalian</div></div></a></div>
                </div>
                <?php else: ?>
                <div style="position:relative;height:230px;">
                    <canvas id="comparisonChart"></canvas>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tables -->
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card card-clean h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-exclamation-triangle text-warning me-2"></i>Perlu Restok</span>
                <a href="<?= site_url('persediaan/stok') ?>" class="small text-decoration-none">Lihat semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small" data-per-page="5">
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="text-end">Stok</th>
                            <th class="text-end">Min</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($lowStockProducts)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">Semua stok aman.</td></tr>
                        <?php else: ?>
                            <?php foreach ($lowStockProducts as $item): ?>
                            <tr>
                                <td>
                                    <div class="fw-medium"><?= esc($item['name']) ?></div>
                                    <div class="text-muted"><code><?= esc($item['code']) ?></code></div>
                                </td>
                                <td class="text-end"><span class="badge bg-danger"><?= format_qty($item['stock_qty']) ?> <?= esc($item['unit_name']) ?></span></td>
                                <td class="text-end text-muted"><?= format_qty($item['min_stock']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-clean h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-receipt text-primary me-2"></i>Penjualan Terbaru</span>
                <a href="<?= site_url('penjualan') ?>" class="small text-decoration-none">Riwayat lengkap</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small" data-per-page="5">
                    <thead>
                        <tr>
                            <th>No. Nota</th>
                            <th>Pelanggan</th>
                            <th>Jenis</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentSales)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada transaksi penjualan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentSales as $sale): ?>
                            <tr>
                                <td>
                                    <a href="<?= site_url('penjualan/' . $sale['id']) ?>" class="fw-semibold text-decoration-none"><?= esc($sale['invoice_no']) ?></a>
                                    <div class="text-muted" style="font-size:0.72rem;"><?= esc(date('d/m/Y H:i', strtotime($sale['sale_date']))) ?></div>
                                </td>
                                <td><?= esc($sale['customer_name'] ?? 'Pelanggan Umum') ?></td>
                                <td><span class="badge rounded-pill <?= $sale['payment_type'] === 'tunai' ? 'bg-success' : 'bg-warning text-dark' ?>"><?= ucfirst(esc($sale['payment_type'])) ?></span></td>
                                <td class="text-end fw-semibold"><?= format_rupiah($sale['total_amount']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const labels = <?= json_encode($chartLabels ?? []) ?>;
    const salesData = <?= json_encode($chartSales ?? []) ?>;
    const purchData = <?= json_encode($chartPurchases ?? []) ?>;

    const trendCtx = document.getElementById('trendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Penjualan',
                    data: salesData,
                    borderColor: '#5b9bd5',
                    backgroundColor: 'rgba(24, 76, 154, 0.08)',
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#184c9a',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: ctx => `Rp ${Math.round(ctx.parsed.y).toLocaleString('id-ID')}`
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { borderDash: [4, 4], color: '#e2e8f0' },
                        ticks: { callback: v => Math.round(v).toLocaleString('id-ID'), font: { size: 11 } }
                    },
                    x: { grid: { display: false }, ticks: { font: { size: 11 } } }
                }
            }
        });
    }

    const compCtx = document.getElementById('comparisonChart');
    if (compCtx) {
        new Chart(compCtx, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'Penjualan', data: salesData, backgroundColor: '#16a34a', borderRadius: 6, barPercentage: 0.7 },
                    { label: 'Pembelian', data: purchData, backgroundColor: '#dc2626', borderRadius: 6, barPercentage: 0.7 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        callbacks: { label: ctx => `${ctx.dataset.label}: Rp ${Math.round(ctx.parsed.y).toLocaleString('id-ID')}` }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { borderDash: [4, 4], color: '#e2e8f0' },
                        ticks: { callback: v => Math.round(v).toLocaleString('id-ID'), font: { size: 11 } }
                    },
                    x: { grid: { display: false }, ticks: { font: { size: 11 } } }
                }
            }
        });
    }

    const topCtx = document.getElementById('topProductsChart');
    const topProducts = <?= json_encode($topProducts ?? []) ?>;
    if (topCtx && topProducts.length > 0) {
        new Chart(topCtx, {
            type: 'doughnut',
            data: {
                labels: topProducts.map(p => p.product_name),
                datasets: [{
                    data: topProducts.map(p => parseFloat(p.total_sales)),
                    backgroundColor: ['#16a34a', '#f59e0b', '#0ea5e9', '#184c9a', '#9333ea'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 10, usePointStyle: true, font: { size: 11 } } },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        callbacks: { label: ctx => `${ctx.label}: Rp ${Math.round(ctx.parsed).toLocaleString('id-ID')}` }
                    }
                }
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
