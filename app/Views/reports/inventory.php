<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="text-muted small">Valuasi persediaan perpetual menggunakan metode <strong>Rata-rata Bergerak (Moving Average)</strong>.</div>
    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print"><i class="bi bi-printer me-1"></i>Cetak</button>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0 small">
            <thead><tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Satuan</th><th class="text-end">Stok</th><th class="text-end">Biaya Rata-rata</th><th class="text-end">Nilai Persediaan</th></tr></thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td><code><?= esc($p['code']) ?></code></td>
                    <td><?= esc($p['name']) ?></td>
                    <td><?= esc($p['category_name']) ?></td>
                    <td><?= esc($p['unit_name']) ?></td>
                    <td class="text-end"><?= format_qty($p['stock_qty']) ?></td>
                    <td class="text-end"><?= format_rupiah($p['avg_cost']) ?></td>
                    <td class="text-end fw-semibold"><?= format_rupiah((float) $p['stock_qty'] * (float) $p['avg_cost']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="6" class="text-end">Total Nilai Persediaan</th><th class="text-end text-primary fs-6"><?= format_rupiah($totalValue) ?></th></tr></tfoot>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
