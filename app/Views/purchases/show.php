<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= site_url('pembelian') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    <?php if (has_role('pemilik') && $purchase['status'] !== 'void' && empty($purchase['approved_by'])): ?>
    <form action="<?= site_url('pembelian/' . $purchase['id'] . '/setujui') ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Setujui Pembelian</button>
    </form>
    <?php endif; ?>
</div>

<div class="card card-clean mb-3">
    <div class="card-body">
        <div class="row g-3 small">
            <div class="col-md-3"><span class="text-muted d-block">No. Pembelian</span><strong><?= esc($purchase['purchase_no']) ?></strong></div>
            <div class="col-md-3"><span class="text-muted d-block">Tanggal</span><strong><?= esc(date('d/m/Y', strtotime($purchase['purchase_date']))) ?></strong></div>
            <div class="col-md-3"><span class="text-muted d-block">Pemasok</span><strong><?= esc($purchase['supplier_name']) ?></strong></div>
            <div class="col-md-3"><span class="text-muted d-block">Jenis Bayar / Status</span><strong><?= ucfirst(esc($purchase['payment_type'])) ?> / <?= strtoupper(esc($purchase['status'])) ?></strong></div>
            <div class="col-md-3"><span class="text-muted d-block">Dicatat Oleh</span><?= esc($purchase['creator_name']) ?></div>
            <div class="col-md-3"><span class="text-muted d-block">Disetujui Oleh</span><?= esc($purchase['approver_name'] ?? 'Belum disetujui') ?></div>
            <div class="col-md-6"><span class="text-muted d-block">Catatan</span><?= esc($purchase['notes'] ?? '-') ?></div>
        </div>
    </div>
</div>

<div class="card card-clean">
    <div class="card-header bg-white fw-semibold py-3">Rincian Item</div>
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th class="text-end">Qty Transaksi</th>
                    <th class="text-end">Konversi Dasar</th>
                    <th class="text-end">Biaya Satuan</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><code><?= esc($item['product_code']) ?></code></td>
                    <td><?= esc($item['product_name']) ?></td>
                    <td class="text-end"><?= format_qty($item['qty']) ?> <?= esc($item['unit_name']) ?></td>
                    <td class="text-end"><?= format_qty($item['base_qty']) ?> <?= esc($item['base_unit_name']) ?></td>
                    <td class="text-end"><?= format_rupiah($item['unit_cost']) ?></td>
                    <td class="text-end fw-semibold"><?= format_rupiah($item['subtotal']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><th colspan="5" class="text-end">Subtotal</th><th class="text-end"><?= format_rupiah($purchase['subtotal']) ?></th></tr>
                <tr><th colspan="5" class="text-end">Diskon</th><th class="text-end"><?= format_rupiah($purchase['discount_amount']) ?></th></tr>
                <tr><th colspan="5" class="text-end">Total</th><th class="text-end text-primary fs-6"><?= format_rupiah($purchase['total_amount']) ?></th></tr>
            </tfoot>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
