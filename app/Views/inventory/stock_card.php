<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
    <div class="d-flex align-items-center gap-2">
        <a href="<?= site_url('persediaan/stok') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
        <form method="get" class="d-flex align-items-center gap-2">
            <?= $this->include('partials/date_range_input') ?>
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        </form>
    </div>
    <button onclick="window.print()" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer me-1"></i>Cetak Kartu Stok</button>
</div>

<div class="card card-clean mb-3">
    <div class="card-body row g-3 small">
        <div class="col-md-3"><span class="text-muted d-block">Kode Barang</span><code><?= esc($product['code']) ?></code></div>
        <div class="col-md-4"><span class="text-muted d-block">Nama Barang</span><strong><?= esc($product['name']) ?></strong> (<?= esc($product['category_name']) ?>)</div>
        <div class="col-md-2"><span class="text-muted d-block">Satuan Dasar</span><strong><?= esc($product['unit_name']) ?></strong></div>
        <div class="col-md-3 text-md-end"><span class="text-muted d-block">Stok Saat Ini</span><strong class="fs-6 text-primary"><?= format_qty($product['stock_qty']) ?> <?= esc($product['unit_name']) ?></strong></div>
    </div>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>No. Referensi</th>
                    <th>Sumber</th>
                    <th>Keterangan</th>
                    <th class="text-end text-success">Masuk</th>
                    <th class="text-end text-danger">Keluar</th>
                    <th class="text-end">Saldo Berjalan</th>
                </tr>
            </thead>
            <tbody>
                <tr class="table-secondary">
                    <td colspan="6" class="fw-semibold">Saldo Awal sebelum <?= esc(date('d/m/Y', strtotime($startDate))) ?></td>
                    <td class="text-end fw-bold"><?= format_qty($openingBalance) ?></td>
                </tr>
                <?php if (empty($movements)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada mutasi stok pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($movements as $m): ?>
                    <tr>
                        <td><?= esc(date('d/m/Y H:i', strtotime($m['movement_date']))) ?></td>
                        <td><code><?= esc($m['reference_no']) ?></code></td>
                        <td><?= esc(ucwords(str_replace('_', ' ', $m['source_type']))) ?></td>
                        <td><?= esc($m['notes'] ?? '-') ?></td>
                        <td class="text-end text-success fw-semibold"><?= $m['movement_type'] === 'in' ? '+' . format_qty($m['qty']) : '-' ?></td>
                        <td class="text-end text-danger fw-semibold"><?= $m['movement_type'] === 'out' ? '-' . format_qty($m['qty']) : '-' ?></td>
                        <td class="text-end fw-bold"><?= format_qty($m['running_balance']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
