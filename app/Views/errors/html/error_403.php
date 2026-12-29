<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Akses Ditolak</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card shadow-sm border-0 text-center" style="max-width:480px;width:100%;">
        <div class="card-body p-5">
            <div class="text-danger mb-3">
                <i class="bi bi-shield-lock" style="font-size:3.5rem;"></i>
            </div>
            <h1 class="display-5 fw-bold text-dark mb-1">403</h1>
            <h5 class="fw-semibold mb-3">Akses Ditolak</h5>
            <p class="text-muted mb-3">
                Maaf, peran Anda (<strong><?= esc(session()->get('role_name') ?? 'Tidak diketahui') ?></strong>)
                tidak memiliki hak akses untuk membuka halaman ini.
            </p>
            <?php if (!empty($requiredRoles)): ?>
                <p class="small text-secondary mb-4">
                    Hak akses yang dibutuhkan:
                    <strong><?= esc(implode(', ', array_map('ucfirst', $requiredRoles))) ?></strong>
                </p>
            <?php endif; ?>
            <a href="<?= site_url('dashboard') ?>" class="btn btn-primary px-4">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>
</body>
</html>
