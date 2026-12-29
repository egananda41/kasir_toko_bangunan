<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= esc($title ?? 'Faktur Penjualan') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; padding: 24px; font-family: system-ui, -apple-system, sans-serif; }
        .doc-sheet { max-width: 800px; margin: 0 auto; background: #fff; padding: 32px; border: 1px solid #cbd5e1; }
        @media print { body { background: #fff; padding: 0; } .doc-sheet { border: 0; padding: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="doc-sheet">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <h4 class="fw-bold mb-0">UD SUMBER REJEKI</h4>
            <div class="small text-muted">Toko Bahan Bangunan &amp; Material</div>
        </div>
        <div class="text-end">
            <h5 class="fw-bold mb-0 text-uppercase text-primary">Faktur Penjualan</h5>
            <div class="small">No. Faktur: <strong><?= esc($sale['invoice_no']) ?></strong></div>
            <div class="small text-muted">Tanggal: <?= esc(date('d/m/Y H:i', strtotime($sale['sale_date']))) ?></div>
            <?php if ($sale['payment_type'] === 'kredit' && !empty($sale['due_date'])): ?>
                <div class="small text-danger fw-semibold">Jatuh Tempo: <?= esc(date('d/m/Y', strtotime($sale['due_date']))) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3 small mb-3">
        <div class="col-6">
            <div class="text-muted">Ditagihkan Kepada:</div>
            <div class="fw-bold"><?= esc($sale['customer_name'] ?? 'Pelanggan Umum') ?></div>
            <div>Telp: <?= esc($sale['customer_phone'] ?? '-') ?></div>
            <div>Alamat: <?= esc($sale['customer_address'] ?? '-') ?></div>
        </div>
        <div class="col-6 text-end">
            <div class="text-muted">Metode &amp; Status:</div>
            <div class="fw-semibold text-uppercase"><?= esc($sale['payment_type']) ?> (<?= esc($sale['payment_method'] ?? 'tunai') ?>)</div>
            <div>Kasir: <?= esc($sale['cashier_name']) ?></div>
        </div>
    </div>

    <table class="table table-bordered table-sm align-middle small mb-3">
        <thead class="table-light">
            <tr>
                <th style="width:40px;" class="text-center">No</th>
                <th>Barang</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Harga Satuan</th>
                <th class="text-end">Diskon</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td><code><?= esc($item['product_code']) ?></code> <?= esc($item['product_name']) ?></td>
                <td class="text-end"><?= format_qty($item['qty']) ?> <?= esc($item['unit_name']) ?></td>
                <td class="text-end"><?= format_rupiah($item['unit_price']) ?></td>
                <td class="text-end"><?= format_rupiah($item['discount_amount']) ?></td>
                <td class="text-end fw-semibold"><?= format_rupiah($item['subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="row justify-content-end small">
        <div class="col-md-6">
            <?php if (!empty($payments)): ?>
                <div class="fw-semibold mb-1">Rincian Pembayaran:</div>
                <ul class="list-unstyled text-muted mb-0">
                    <?php foreach ($payments as $p): ?>
                        <li>&bull; <?= esc($p['method_label']) ?>: <?= format_rupiah($p['amount']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <div class="col-md-6">
            <table class="table table-sm table-borderless mb-0">
                <tr><td>Subtotal</td><td class="text-end"><?= format_rupiah($sale['subtotal']) ?></td></tr>
                <tr><td>Diskon</td><td class="text-end"><?= format_rupiah($sale['discount_amount']) ?></td></tr>
                <tr class="border-top fw-bold fs-6"><td>Total Tagihan</td><td class="text-end text-primary"><?= format_rupiah($sale['total_amount']) ?></td></tr>
                <tr><td>Dibayar</td><td class="text-end"><?= format_rupiah($sale['paid_amount']) ?></td></tr>
                <?php if ($sale['payment_type'] === 'kredit'): ?>
                    <?php $rem = max(0, (float) $sale['total_amount'] - min((float) $sale['total_amount'], (float) $sale['paid_amount'])); ?>
                    <tr class="fw-bold text-danger"><td>Sisa Tagihan</td><td class="text-end"><?= format_rupiah($rem) ?></td></tr>
                <?php else: ?>
                    <tr><td>Kembalian</td><td class="text-end"><?= format_rupiah($sale['change_amount']) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-sm btn-primary px-4">Cetak Faktur</button>
        <a href="<?= site_url('penjualan/' . $sale['id']) ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>
</div>
</body>
</html>
