<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= site_url('persediaan/opname') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    <?php if (has_role('pemilik') && $opname['status'] === 'pending'): ?>
    <form action="<?= site_url('persediaan/opname/' . $opname['id'] . '/setujui') ?>" method="post">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Setujui Penyesuaian</button>
    </form>
    <?php endif; ?>
</div>

<div class="card card-clean mb-3">
    <div class="card-body row g-3 small">
        <div class="col-md-3"><span class="text-muted d-block">No. Opname</span><strong><?= esc($opname['opname_no']) ?></strong></div>
        <div class="col-md-3"><span class="text-muted d-block">Tanggal</span><strong><?= esc(date('d/m/Y', strtotime($opname['opname_date']))) ?></strong></div>
        <div class="col-md-3"><span class="text-muted d-block">Dibuat Oleh</span><?= esc($opname['creator_name']) ?></div>
        <div class="col-md-3"><span class="text-muted d-block">Status</span><span class="badge bg-secondary"><?= strtoupper(esc($opname['status'])) ?></span></div>
    </div>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="text-end">Stok Sistem</th>
                    <th class="text-end">Stok Fisik</th>
                    <th class="text-end">Selisih</th>
                    <th class="text-end">Nilai Selisih</th>
                    <th>Alasan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><code><?= esc($item['product_code']) ?></code> <?= esc($item['product_name']) ?></td>
                    <td class="text-end"><?= format_qty($item['system_qty']) ?></td>
                    <td class="text-end"><?= format_qty($item['physical_qty']) ?></td>
                    <td class="text-end fw-semibold"><?= format_qty($item['diff_qty']) ?></td>
                    <td class="text-end"><?= format_rupiah($item['diff_value']) ?></td>
                    <td><?= esc($item['reason'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
