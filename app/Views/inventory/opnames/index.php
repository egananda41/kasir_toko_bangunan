<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="text-muted mb-0">Daftar dokumen stok opname dan penyesuaian selisih fisik</h6>
    <?php if (has_role('admin')): ?>
    <a href="<?= site_url('persediaan/opname/tambah') ?>" class="btn btn-sm btn-success"><i class="bi bi-plus-lg me-1"></i>Buat Stok Opname</a>
    <?php endif; ?>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. Opname</th>
                    <th>Tanggal</th>
                    <th>Dibuat Oleh</th>
                    <th>Disetujui Oleh</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($opnames)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada dokumen stok opname.</td></tr>
                <?php else: ?>
                    <?php foreach ($opnames as $o): ?>
                    <?php $badge = match($o['status']) { 'approved' => 'bg-success', 'rejected' => 'bg-danger', default => 'bg-warning text-dark' }; ?>
                    <tr>
                        <td class="fw-medium"><?= esc($o['opname_no']) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($o['opname_date']))) ?></td>
                        <td><?= esc($o['creator_name']) ?></td>
                        <td><?= esc($o['approver_name'] ?? '-') ?></td>
                        <td><span class="badge <?= $badge ?>"><?= ucfirst(esc($o['status'])) ?></span></td>
                        <td class="text-center"><a href="<?= site_url('persediaan/opname/' . $o['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
