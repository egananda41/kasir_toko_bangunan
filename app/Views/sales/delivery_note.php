<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= esc($title ?? 'Surat Jalan') ?></title>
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
            <h5 class="fw-bold mb-0 text-uppercase">Surat Jalan</h5>
            <div class="small">Ref. Nota: <strong><?= esc($sale['invoice_no']) ?></strong></div>
            <div class="small text-muted">Tanggal: <?= esc(date('d/m/Y H:i', strtotime($sale['sale_date']))) ?></div>
        </div>
    </div>

    <div class="row g-3 small mb-3">
        <div class="col-6">
            <div class="text-muted">Kepada Yth:</div>
            <div class="fw-bold"><?= esc($sale['customer_name'] ?? 'Pelanggan Umum') ?></div>
            <div>Telp: <?= esc($sale['customer_phone'] ?? '-') ?></div>
            <div>Alamat: <?= esc($sale['customer_address'] ?? '-') ?></div>
        </div>
        <div class="col-6 text-end">
            <div class="text-muted">Petugas Kasir / Gudang:</div>
            <div class="fw-semibold"><?= esc($sale['cashier_name']) ?></div>
        </div>
    </div>

    <table class="table table-bordered table-sm align-middle small mb-4">
        <thead class="table-light">
            <tr>
                <th style="width:45px;" class="text-center">No</th>
                <th style="width:110px;">Kode</th>
                <th>Nama Barang</th>
                <th style="width:140px;" class="text-end">Jumlah</th>
                <th style="width:160px;">Keterangan / Cek</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
                <td class="text-center"><?= $i + 1 ?></td>
                <td><code><?= esc($item['product_code']) ?></code></td>
                <td class="fw-medium"><?= esc($item['product_name']) ?></td>
                <td class="text-end fw-semibold"><?= format_qty($item['qty']) ?> <?= esc($item['unit_name']) ?></td>
                <td></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="row text-center small mt-5 pt-3">
        <div class="col-4">
            <div>Penerima / Pembeli,</div>
            <div style="height:60px;"></div>
            <div class="border-top d-inline-block px-4 pt-1">( ......................... )</div>
        </div>
        <div class="col-4">
            <div>Pengirim / Sopir,</div>
            <div style="height:60px;"></div>
            <div class="border-top d-inline-block px-4 pt-1">( ......................... )</div>
        </div>
        <div class="col-4">
            <div>Hormat Kami,</div>
            <div style="height:60px;"></div>
            <div class="border-top d-inline-block px-4 pt-1"><?= esc($sale['cashier_name']) ?></div>
        </div>
    </div>

    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-sm btn-primary px-4">Cetak Surat Jalan</button>
        <a href="<?= site_url('penjualan/' . $sale['id']) ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>
</div>
</body>
</html>
