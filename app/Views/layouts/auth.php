<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Login — UD Sumber Rejeki') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    <style>
        .login-shell {
            min-height: 100vh;
            background-color: #f7f9fa;
        }
        .login-brand-panel {
            background: linear-gradient(155deg, #184c9a 0%, #0f2f63 60%, #0b1e3d 100%);
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .login-brand-panel::before {
            content: '';
            position: absolute;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            top: -120px;
            right: -120px;
        }
        .login-brand-panel::after {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.04);
            bottom: -90px;
            left: -80px;
        }
        .login-feature-item {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            padding: 0.85rem 1rem;
            backdrop-filter: blur(4px);
        }
        .login-form-card {
            width: 100%;
            max-width: 430px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
        }
        .login-input-group .input-group-text {
            background-color: #f8fafc;
            border-color: #e2e8f0;
            color: #64748b;
        }
        .login-input-group .form-control {
            border-color: #e2e8f0;
            padding-top: 0.62rem;
            padding-bottom: 0.62rem;
            font-size: 0.92rem;
        }
        .login-input-group .form-control:focus {
            border-color: #184c9a;
            box-shadow: 0 0 0 0.18rem rgba(24, 76, 154, 0.14);
        }
    </style>
</head>
<body class="login-shell">
    <?= $this->renderSection('content') ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[required], select[required], textarea[required]').forEach(field => {
            const container = field.closest('.mb-3, .mb-4, [class*="col-"]') || field.parentElement;
            if (!container) return;
            const label = container.querySelector('label.form-label');
            if (!label || label.querySelector('.req-star, .text-danger')) return;
            const star = document.createElement('span');
            star.className = 'text-danger fw-bold ms-1 req-star';
            star.textContent = '*';
            label.appendChild(star);
        });
    });
    </script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
