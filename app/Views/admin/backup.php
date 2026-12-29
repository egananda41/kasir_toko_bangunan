<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h6 class="text-muted mb-0">Cadangkan seluruh struktur dan data tabel ke file <code>.sql</code></h6>
    </div>
    <a href="<?= site_url('pengaturan/backup/download') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-download me-1"></i>Unduh Backup (.sql)
    </a>
</div>

<div class="card card-clean">
    <div class="card-header bg-white fw-semibold py-3">Ringkasan Tabel Database</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Nama Tabel</th>
                    <th class="text-end">Jumlah Baris</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tables as $t): ?>
                <tr>
                    <td><code><?= esc($t['name']) ?></code></td>
                    <td class="text-end fw-semibold"><?= number_format($t['rows']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
