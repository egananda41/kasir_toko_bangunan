<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="text-muted mb-0">Kelola akun pengguna dan peran akses sistem</h6>
    <a href="<?= site_url('pengguna/tambah') ?>" class="btn btn-sm btn-success"><i class="bi bi-person-plus me-1"></i>Tambah Pengguna</a>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Nama Lengkap</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><code><?= esc($u['username']) ?></code></td>
                    <td class="fw-medium"><?= esc($u['full_name']) ?></td>
                    <td><?= esc($u['email'] ?? '-') ?></td>
                    <td><span class="badge bg-primary"><?= esc($u['role_name']) ?></span></td>
                    <td><span class="badge <?= (int) $u['is_active'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $u['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                    <td><?= $u['last_login_at'] ? esc(date('d/m/Y H:i', strtotime($u['last_login_at']))) : 'Belum pernah' ?></td>
                    <td class="text-center">
                        <a href="<?= site_url('pengguna/edit/' . $u['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
