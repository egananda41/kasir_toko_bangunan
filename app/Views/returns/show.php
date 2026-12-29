<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= site_url('retur') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    <div class="d-flex gap-2">
        <?php if (has_role('admin') && $return['status'] === 'pending'): ?>
        <form action="<?= site_url('retur/' . $return['id'] . '/proses') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-info text-dark"><i class="bi bi-gear me-1"></i>Proses Retur</button>
        </form>
        <?php endif; ?>
        <?php if (has_role('pemilik') && in_array($return['status'], ['pending', 'processed'], true)): ?>
        <form action="<?= site_url('retur/' . $return['id'] . '/setujui') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Setujui Retur</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="card card-clean mb-3">
    <div class="card-body row g-3 small">
        <div class="col-md-3"><span class="text-muted d-block">No. Retur</span><strong><?= esc($return['return_no']) ?></strong></div>
        <div class="col-md-3"><span class="text-muted d-block">Jenis</span><strong><?= $return['return_type'] === 'sale' ? 'Retur Penjualan' : 'Retur Pembelian' ?></strong></div>
        <div class="col-md-3"><span class="text-muted d-block">Ref. Transaksi</span><strong><?= esc($return['reference_no']) ?></strong></div>
        <div class="col-md-3"><span class="text-muted d-block">Status</span><span class="badge bg-secondary"><?= strtoupper(esc($return['status'])) ?></span></div>
        <div class="col-md-3"><span class="text-muted d-block">Diajukan Oleh</span><?= esc($return['requester_name']) ?></div>
        <div class="col-md-3"><span class="text-muted d-block">Diproses Oleh</span><?= esc($return['processor_name'] ?? '-') ?></div>
        <div class="col-md-3"><span class="text-muted d-block">Disetujui Oleh</span><?= esc($return['approver_name'] ?? '-') ?></div>
        <div class="col-md-3"><span class="text-muted d-block">Alasan</span><?= esc($return['reason'] ?? '-') ?></div>
    </div>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="text-end">Qty</th>
                    <th>Kondisi</th>
                    <th class="text-end">Subtotal</th>
                    <?php if (has_role(['pemilik', 'admin'])): ?>
                    <th class="text-end">HPP Dibalik</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><code><?= esc($item['product_code']) ?></code> <?= esc($item['product_name']) ?></td>
                    <td class="text-end"><?= format_qty($item['qty']) ?> <?= esc($item['unit_name']) ?></td>
                    <td><?= $item['item_condition'] === 'resellable' ? 'Layak Jual' : 'Rusak' ?></td>
                    <td class="text-end fw-semibold"><?= format_rupiah($item['subtotal']) ?></td>
                    <?php if (has_role(['pemilik', 'admin'])): ?>
                    <td class="text-end"><?= format_rupiah($item['cogs_amount']) ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
