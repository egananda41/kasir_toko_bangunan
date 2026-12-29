<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-end mb-3">
    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print"><i class="bi bi-printer me-1"></i>Cetak</button>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-clean h-100">
            <div class="card-header bg-white fw-semibold py-2 d-flex justify-content-between">
                <span>Saldo Piutang Pelanggan</span><strong class="text-success"><?= format_rupiah($totalReceivables) ?></strong>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0 small">
                    <thead><tr><th>No. Nota</th><th>Pelanggan</th><th>Jatuh Tempo</th><th class="text-end">Sisa</th></tr></thead>
                    <tbody>
                        <?php if (empty($receivables)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada saldo piutang berjalan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($receivables as $r): ?>
                            <tr>
                                <td><?= esc($r['invoice_no']) ?></td>
                                <td><?= esc($r['customer_name']) ?></td>
                                <td><?= $r['due_date'] ? esc(date('d/m/Y', strtotime($r['due_date']))) : '-' ?></td>
                                <td class="text-end fw-semibold"><?= format_rupiah($r['remaining_amount']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-clean h-100">
            <div class="card-header bg-white fw-semibold py-2 d-flex justify-content-between">
                <span>Saldo Utang Pemasok</span><strong class="text-danger"><?= format_rupiah($totalPayables) ?></strong>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0 small">
                    <thead><tr><th>No. Pembelian</th><th>Pemasok</th><th>Jatuh Tempo</th><th class="text-end">Sisa</th></tr></thead>
                    <tbody>
                        <?php if (empty($payables)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada saldo utang berjalan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($payables as $p): ?>
                            <tr>
                                <td><?= esc($p['purchase_no']) ?></td>
                                <td><?= esc($p['supplier_name']) ?></td>
                                <td><?= $p['due_date'] ? esc(date('d/m/Y', strtotime($p['due_date']))) : '-' ?></td>
                                <td class="text-end fw-semibold"><?= format_rupiah($p['remaining_amount']) ?></td>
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
