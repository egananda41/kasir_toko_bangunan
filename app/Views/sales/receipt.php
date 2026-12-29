<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= esc($title ?? 'Nota Penjualan') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: monospace; background: #f8fafc; padding: 20px; }
        .receipt { max-width: 380px; margin: 0 auto; background: #fff; padding: 20px; border: 1px dashed #94a3b8; }
        @media print { body { background: #fff; padding: 0; } .receipt { border: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="receipt">
    <div class="text-center mb-3">
        <h5 class="fw-bold mb-0">UD SUMBER REJEKI</h5>
        <div class="small">Toko Bahan Bangunan</div>
        <hr class="my-2">
    </div>
    <div class="small mb-2">
        <div>No. Nota : <?= esc($sale['invoice_no']) ?></div>
        <div>Tanggal  : <?= esc(date('d/m/Y H:i', strtotime($sale['sale_date']))) ?></div>
        <div>Kasir    : <?= esc($sale['cashier_name']) ?></div>
        <div>Pelanggan: <?= esc($sale['customer_name'] ?? 'Pelanggan Umum') ?></div>
        <div>Jenis    : <?= strtoupper(esc($sale['payment_type'])) ?></div>
    </div>
    <hr class="my-2">
    <table class="table table-sm table-borderless small mb-2">
        <tbody>
            <?php foreach ($items as $item): ?>
            <tr>
                <td colspan="2" class="p-0 fw-bold"><?= esc($item['product_name']) ?></td>
            </tr>
            <tr>
                <td class="p-0"><?= format_qty($item['qty']) ?> <?= esc($item['unit_name']) ?> x <?= format_rupiah($item['unit_price']) ?></td>
                <td class="p-0 text-end"><?= format_rupiah($item['subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <hr class="my-2">
    <div class="small">
        <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= format_rupiah($sale['subtotal']) ?></span></div>
        <div class="d-flex justify-content-between"><span>Diskon</span><span><?= format_rupiah($sale['discount_amount']) ?></span></div>
        <div class="d-flex justify-content-between fw-bold fs-6 mt-1"><span>TOTAL</span><span><?= format_rupiah($sale['total_amount']) ?></span></div>
        <div class="d-flex justify-content-between"><span>Bayar</span><span><?= format_rupiah($sale['paid_amount']) ?></span></div>
        <div class="d-flex justify-content-between"><span>Kembali</span><span><?= format_rupiah($sale['change_amount']) ?></span></div>
    </div>
    <hr class="my-2">
    <div class="text-center small">Terima kasih atas kunjungan Anda!</div>
    <div class="text-center mt-3 no-print">
        <button onclick="window.print()" class="btn btn-sm btn-primary">Cetak Nota</button>
        <a href="<?= site_url('penjualan/' . $sale['id']) ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>
</div>
</body>
</html>
