<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2 filter-form">
        <?= $this->include('partials/date_range_input') ?>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
    </form>
    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print"><i class="bi bi-printer me-1"></i>Cetak</button>
</div>

<div class="card card-clean mb-3">
    <div class="card-header bg-white fw-semibold py-2 d-flex justify-content-between">
        <span>A. Arus Kas Operasional</span>
        <span>Masuk: <?= format_rupiah($opIn) ?> | Keluar: <?= format_rupiah($opOut) ?> | Bersih: <strong><?= format_rupiah($opIn - $opOut) ?></strong></span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0 small">
            <thead><tr><th>Tanggal</th><th>No. Entri</th><th>Kategori</th><th>Keterangan</th><th class="text-end">Masuk</th><th class="text-end">Keluar</th></tr></thead>
            <tbody>
                <?php if (empty($operational)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">Belum ada arus kas operasional pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($operational as $e): ?>
                    <tr>
                        <td><?= esc(date('d/m/Y', strtotime($e['entry_date']))) ?></td>
                        <td><?= esc($e['entry_no']) ?></td>
                        <td><?= esc(ucwords(str_replace('_', ' ', $e['category']))) ?></td>
                        <td><?= esc($e['description'] ?? '-') ?></td>
                        <td class="text-end text-success"><?= $e['entry_type'] === 'in' ? format_rupiah($e['amount']) : '-' ?></td>
                        <td class="text-end text-danger"><?= $e['entry_type'] === 'out' ? format_rupiah($e['amount']) : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card card-clean">
    <div class="card-header bg-white fw-semibold py-2 d-flex justify-content-between">
        <span>B. Arus Kas Modal &amp; Prive Pemilik</span>
        <span>Masuk: <?= format_rupiah($eqIn) ?> | Keluar: <?= format_rupiah($eqOut) ?> | Bersih: <strong><?= format_rupiah($eqIn - $eqOut) ?></strong></span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0 small">
            <thead><tr><th>Tanggal</th><th>No. Entri</th><th>Kategori</th><th>Keterangan</th><th class="text-end">Masuk</th><th class="text-end">Keluar</th></tr></thead>
            <tbody>
                <?php if (empty($equity)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">Belum ada transaksi modal/prive pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($equity as $e): ?>
                    <tr>
                        <td><?= esc(date('d/m/Y', strtotime($e['entry_date']))) ?></td>
                        <td><?= esc($e['entry_no']) ?></td>
                        <td><?= esc(ucwords(str_replace('_', ' ', $e['category']))) ?></td>
                        <td><?= esc($e['description'] ?? '-') ?></td>
                        <td class="text-end text-success"><?= $e['entry_type'] === 'in' ? format_rupiah($e['amount']) : '-' ?></td>
                        <td class="text-end text-danger"><?= $e['entry_type'] === 'out' ? format_rupiah($e['amount']) : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
