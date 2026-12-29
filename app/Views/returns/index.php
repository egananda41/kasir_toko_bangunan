<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" class="d-flex flex-wrap gap-2 filter-form">
        <select name="return_type" class="form-select form-select-sm" style="width:160px;">
            <option value="">Semua Jenis</option>
            <option value="sale" <?= $type === 'sale' ? 'selected' : '' ?>>Retur Penjualan</option>
            <option value="purchase" <?= $type === 'purchase' ? 'selected' : '' ?>>Retur Pembelian</option>
        </select>
        <select name="status" class="form-select form-select-sm" style="width:150px;">
            <option value="">Semua Status</option>
            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Diajukan</option>
            <option value="processed" <?= $status === 'processed' ? 'selected' : '' ?>>Diproses</option>
            <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Disetujui</option>
            <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
        </select>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
    </form>

    <?php if (has_role(['kasir', 'admin'])): ?>
    <a href="<?= site_url('retur/tambah') ?>" class="btn btn-sm btn-success"><i class="bi bi-plus-lg me-1"></i>Ajukan Retur</a>
    <?php endif; ?>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. Retur</th>
                    <th>Tanggal</th>
                    <th>Jenis</th>
                    <th>Ref. Transaksi</th>
                    <th>Penyelesaian</th>
                    <th class="text-end">Total Nilai</th>
                    <th>Status</th>
                    <th>Diajukan Oleh</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($returns)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada pengajuan retur.</td></tr>
                <?php else: ?>
                    <?php foreach ($returns as $r): ?>
                    <?php $badge = match($r['status']) { 'approved' => 'bg-success', 'processed' => 'bg-info text-dark', 'rejected' => 'bg-danger', default => 'bg-warning text-dark' }; ?>
                    <tr>
                        <td class="fw-medium"><?= esc($r['return_no']) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($r['return_date']))) ?></td>
                        <td><?= $r['return_type'] === 'sale' ? 'Retur Penjualan' : 'Retur Pembelian' ?></td>
                        <td><?= esc($r['reference_no']) ?></td>
                        <td><?= $r['settlement_method'] === 'cash' ? 'Tunai' : 'Potong Tagihan' ?></td>
                        <td class="text-end fw-semibold"><?= format_rupiah($r['total_amount']) ?></td>
                        <td><span class="badge <?= $badge ?>"><?= ucfirst(esc($r['status'])) ?></span></td>
                        <td><?= esc($r['requester_name']) ?></td>
                        <td class="text-center"><a href="<?= site_url('retur/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
