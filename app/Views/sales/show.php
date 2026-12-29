<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <a href="<?= site_url('penjualan') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('penjualan/' . $sale['id'] . '/nota') ?>" target="_blank" class="btn btn-sm btn-primary"><i class="bi bi-printer me-1"></i>Cetak Nota</a>
        <a href="<?= site_url('penjualan/' . $sale['id'] . '/faktur') ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-text me-1"></i>Cetak Faktur</a>
        <a href="<?= site_url('penjualan/' . $sale['id'] . '/surat-jalan') ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-truck me-1"></i>Surat Jalan</a>
    </div>
</div>

<div class="card card-clean mb-3">
    <div class="card-body row g-3 small">
        <div class="col-md-3"><span class="text-muted d-block">No. Nota</span><strong><?= esc($sale['invoice_no']) ?></strong></div>
        <div class="col-md-3"><span class="text-muted d-block">Tanggal</span><strong><?= esc(date('d/m/Y H:i', strtotime($sale['sale_date']))) ?></strong></div>
        <div class="col-md-3"><span class="text-muted d-block">Pelanggan</span><strong><?= esc($sale['customer_name'] ?? 'Pelanggan Umum') ?></strong></div>
        <div class="col-md-3"><span class="text-muted d-block">Kasir</span><strong><?= esc($sale['cashier_name']) ?></strong></div>
    </div>
</div>

<div class="card card-clean">
    <div class="card-header bg-white fw-semibold py-3">Rincian Item Penjualan</div>
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="text-end">Qty</th>
                    <th class="text-end">Harga</th>
                    <th class="text-end">Diskon</th>
                    <th class="text-end">Subtotal</th>
                    <?php if (has_role(['pemilik', 'admin'])): ?>
                    <th class="text-end">HPP Historis</th>
                    <th class="text-end">Laba Kotor Item</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <?php $gross = (float) $item['subtotal'] - (float) $item['cogs_total']; ?>
                <tr>
                    <td><code><?= esc($item['product_code']) ?></code> <?= esc($item['product_name']) ?></td>
                    <td class="text-end"><?= format_qty($item['qty']) ?> <?= esc($item['unit_name']) ?></td>
                    <td class="text-end"><?= format_rupiah($item['unit_price']) ?></td>
                    <td class="text-end"><?= format_rupiah($item['discount_amount']) ?></td>
                    <td class="text-end fw-semibold"><?= format_rupiah($item['subtotal']) ?></td>
                    <?php if (has_role(['pemilik', 'admin'])): ?>
                    <td class="text-end"><?= format_rupiah($item['cogs_total']) ?></td>
                    <td class="text-end fw-semibold <?= $gross < 0 ? 'text-danger' : 'text-success' ?>"><?= format_rupiah($gross) ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><th colspan="4" class="text-end">Total Penjualan</th><th class="text-end text-primary"><?= format_rupiah($sale['total_amount']) ?></th><?php if (has_role(['pemilik', 'admin'])): ?><th class="text-end"><?= format_rupiah($sale['total_cogs']) ?></th><th class="text-end text-success"><?= format_rupiah((float) $sale['total_amount'] - (float) $sale['total_cogs']) ?></th><?php endif; ?></tr>
            </tfoot>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
