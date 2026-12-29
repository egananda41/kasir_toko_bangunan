<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="alert alert-warning small py-2">
    <i class="bi bi-lock me-1"></i>Periode yang sudah <strong>Ditutup</strong> dikunci agar transaksi historis tidak berubah secara tidak sengaja.
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Periode</th>
                    <th>Tanggal Mulai</th>
                    <th>Tanggal Akhir</th>
                    <th>Status</th>
                    <th>Ditutup Oleh</th>
                    <th>Waktu Tutup</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($periods)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada periode akuntansi.</td></tr>
                <?php else: ?>
                    <?php foreach ($periods as $p): ?>
                    <tr>
                        <td class="fw-semibold"><?= sprintf('%04d-%02d', $p['period_year'], $p['period_month']) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($p['start_date']))) ?></td>
                        <td><?= esc(date('d/m/Y', strtotime($p['end_date']))) ?></td>
                        <td><span class="badge <?= $p['status'] === 'open' ? 'bg-success' : 'bg-secondary' ?>"><?= $p['status'] === 'open' ? 'Terbuka' : 'Ditutup' ?></span></td>
                        <td><?= esc($p['closed_by_name'] ?? '-') ?></td>
                        <td><?= $p['closed_at'] ? esc(date('d/m/Y H:i', strtotime($p['closed_at']))) : '-' ?></td>
                        <td class="text-center">
                            <?php if ($p['status'] === 'open'): ?>
                            <form action="<?= site_url('keuangan/periode/' . $p['id'] . '/tutup') ?>" method="post" onsubmit="return confirm('Tutup periode ini?')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-lock me-1"></i>Tutup Periode</button>
                            </form>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
