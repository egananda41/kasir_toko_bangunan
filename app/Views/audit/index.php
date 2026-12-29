<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form method="get" class="d-flex flex-wrap gap-2 mb-3 filter-form">
    <select name="module" class="form-select form-select-sm" style="width:180px;">
        <option value="">Semua Modul</option>
        <?php foreach ($modules as $m): ?>
            <option value="<?= esc($m['module']) ?>" <?= $module === $m['module'] ? 'selected' : '' ?>><?= esc(ucfirst($m['module'])) ?></option>
        <?php endforeach; ?>
    </select>
    <?= $this->include('partials/date_range_input') ?>
    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
</form>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Modul</th>
                    <th>Aksi</th>
                    <th>Referensi</th>
                    <th>Deskripsi</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada catatan aktivitas pada periode ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="text-nowrap"><?= esc(date('d/m/Y H:i:s', strtotime($log['created_at']))) ?></td>
                        <td><?= esc($log['full_name'] ?? $log['username'] ?? 'Sistem/Guest') ?></td>
                        <td><span class="badge bg-light text-dark border"><?= esc($log['module']) ?></span></td>
                        <td><code><?= esc($log['action']) ?></code></td>
                        <td><?= $log['reference_table'] ? esc($log['reference_table'] . '#' . $log['reference_id']) : '-' ?></td>
                        <td><?= esc($log['description'] ?? '-') ?></td>
                        <td><?= esc($log['ip_address'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
