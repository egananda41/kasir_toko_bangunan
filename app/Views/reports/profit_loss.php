<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2 filter-form">
        <?= $this->include('partials/date_range_input') ?>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
    </form>
    <div class="d-flex gap-2 no-print">
        <button type="button" id="exportPlPdfBtn" class="btn btn-sm btn-outline-danger"><i class="bi bi-filetype-pdf me-1"></i>Export PDF</button>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i>Cetak</button>
    </div>
</div>

<div class="card card-clean mx-auto" style="max-width:780px;">
    <div class="card-body p-4">
        <div class="text-center mb-4">
            <h5 class="fw-bold mb-0">UD SUMBER REJEKI</h5>
            <div class="fw-semibold">LAPORAN LABA RUGI MANAJERIAL</div>
            <div class="small text-muted">Periode: <?= esc(date('d/m/Y', strtotime($startDate))) ?> s/d <?= esc(date('d/m/Y', strtotime($endDate))) ?></div>
        </div>

        <table class="table table-sm align-middle mb-0" id="profitLossTable" data-no-interactive="true">
            <tbody>
                <tr class="table-light"><th colspan="2">PENDAPATAN</th></tr>
                <tr><td class="ps-4">Penjualan Bruto</td><td class="text-end"><?= format_rupiah($grossSales) ?></td></tr>
                <tr><td class="ps-4">(-) Diskon Penjualan</td><td class="text-end text-danger">(<?= format_rupiah($discounts) ?>)</td></tr>
                <tr><td class="ps-4">(-) Retur Penjualan</td><td class="text-end text-danger">(<?= format_rupiah($salesReturns) ?>)</td></tr>
                <tr class="fw-semibold border-top"><td>Penjualan Bersih</td><td class="text-end"><?= format_rupiah($netSales) ?></td></tr>

                <tr class="table-light"><th colspan="2" class="pt-3">HARGA POKOK PENJUALAN (HPP)</th></tr>
                <tr><td class="ps-4">HPP Penjualan (Moving Average)</td><td class="text-end"><?= format_rupiah($grossCogs) ?></td></tr>
                <tr><td class="ps-4">(-) Pembalikan HPP Retur Layak Jual</td><td class="text-end text-success">(<?= format_rupiah($cogsReversed) ?>)</td></tr>
                <tr class="fw-semibold border-top"><td>HPP Bersih</td><td class="text-end"><?= format_rupiah($netCogs) ?></td></tr>

                <tr class="table-primary fw-bold fs-6">
                    <td>LABA KOTOR</td>
                    <td class="text-end"><?= format_rupiah($grossProfit) ?></td>
                </tr>

                <tr class="table-light"><th colspan="2" class="pt-3">BIAYA OPERASIONAL</th></tr>
                <?php if (empty($expenseRows)): ?>
                    <tr><td class="ps-4 text-muted">Tidak ada biaya operasional tercatat</td><td class="text-end">Rp 0</td></tr>
                <?php else: ?>
                    <?php foreach ($expenseRows as $er): ?>
                    <tr><td class="ps-4"><?= esc($er['category_name']) ?></td><td class="text-end"><?= format_rupiah($er['total']) ?></td></tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <tr class="fw-semibold border-top"><td>Total Biaya Operasional</td><td class="text-end text-danger">(<?= format_rupiah($totalExpenses) ?>)</td></tr>

                <tr class="table-light"><th colspan="2" class="pt-3">PENYESUAIAN PERSEDIAAN</th></tr>
                <tr><td class="ps-4">Selisih Stok Opname Disetujui</td><td class="text-end"><?= format_rupiah($opnameAdj) ?></td></tr>

                <tr class="<?= $profitBeforeTax >= 0 ? 'table-success' : 'table-danger' ?> fw-bold fs-5">
                    <td>LABA SEBELUM PAJAK</td>
                    <td class="text-end"><?= format_rupiah($profitBeforeTax) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="mt-4 pt-2 border-top small text-muted fst-italic">
            Catatan: Laporan laba rugi manajerial berbasis akrual sederhana sebelum pajak (tidak mencakup penyusutan &amp; pajak). Setoran modal dan prive pemilik dipisahkan dari laporan ini.
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.getElementById('exportPlPdfBtn')?.addEventListener('click', function () {
    if (!window.jspdf || !window.jspdf.jsPDF) return;
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'portrait', unit: 'pt', format: 'a4' });
    doc.setFontSize(14);
    doc.setTextColor(24, 76, 154);
    doc.text('UD SUMBER REJEKI', 40, 40);
    doc.setFontSize(12);
    doc.setTextColor(15, 23, 42);
    doc.text('LAPORAN LABA RUGI MANAJERIAL', 40, 58);
    doc.setFontSize(9);
    doc.setTextColor(100, 116, 139);
    doc.text('Periode: <?= esc(date('d/m/Y', strtotime($startDate))) ?> s/d <?= esc(date('d/m/Y', strtotime($endDate))) ?>', 40, 74);

    doc.autoTable({
        html: '#profitLossTable',
        startY: 90,
        theme: 'grid',
        styles: { fontSize: 9, cellPadding: 6 },
        columnStyles: { 1: { halign: 'right' } },
        margin: { left: 40, right: 40 }
    });

    const finalY = doc.lastAutoTable ? doc.lastAutoTable.finalY + 18 : 400;
    doc.setFontSize(8);
    doc.setTextColor(100, 116, 139);
    doc.text('Catatan: Laporan laba rugi manajerial berbasis akrual sederhana sebelum pajak (tidak mencakup penyusutan & pajak).', 40, finalY);
    doc.save('laporan_laba_rugi.pdf');
});
</script>
<?= $this->endSection() ?>
