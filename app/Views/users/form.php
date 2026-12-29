<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $isEdit = !empty($user); ?>
<div class="mb-3">
    <a href="<?= site_url('pengguna') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="card card-clean" style="max-width:680px;">
    <div class="card-header bg-white fw-semibold py-3"><?= $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?></div>
    <div class="card-body">
        <form action="<?= $isEdit ? site_url('pengguna/update/' . $user['id']) : site_url('pengguna/simpan') ?>" method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Username</label>
                    <input type="text" name="username" class="form-control" value="<?= esc(old('username', $user['username'] ?? '')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Peran (Role)</label>
                    <select name="role_id" class="form-select" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['id'] ?>" <?= (string) old('role_id', $user['role_id'] ?? '') === (string) $r['id'] ? 'selected' : '' ?>><?= esc($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="full_name" class="form-control" value="<?= esc(old('full_name', $user['full_name'] ?? '')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= esc(old('email', $user['email'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kata Sandi <?= $isEdit ? '(kosongkan jika tidak diubah)' : '' ?></label>
                    <input type="password" name="password" class="form-control" <?= $isEdit ? '' : 'required' ?> minlength="6">
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="user_active" value="1"
                               <?= old('is_active', $user['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="user_active">Akun Aktif</label>
                    </div>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                <a href="<?= site_url('pengguna') ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
