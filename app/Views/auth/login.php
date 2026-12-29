<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">
        <!-- Panel Kiri: Branding & Ringkasan Sistem (Desktop) -->
        <div class="col-lg-6 d-none d-lg-flex flex-column justify-content-between p-5 login-brand-panel">
            <div class="position-relative" style="z-index:1;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center shadow-sm" style="width:46px;height:46px;">
                        <i class="bi bi-cart3 fs-4"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-5 lh-1">UD Sumber Rejeki</div>
                        <div class="small text-white-50">Toko Bahan Bangunan</div>
                    </div>
                </div>
            </div>

            <div class="position-relative my-auto py-4" style="z-index:1;max-width:480px;">
                <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-25 px-3 py-2 rounded-pill mb-3">
                    <i class="bi bi-shield-check me-1"></i> Sistem Terintegrasi
                </span>
                <h2 class="fw-bold display-6 mb-3" style="line-height:1.25;">
                    Kelola Kasir, Stok, dan Keuangan dalam Satu Tempat.
                </h2>
                <p class="text-white-50 mb-4">
                    Pencatatan penjualan POS, pembelian, persediaan perpetual <em>Moving Average</em>, utang/piutang, hingga laporan laba rugi manajerial.
                </p>

                <div class="d-flex flex-column gap-2">
                    <div class="login-feature-item d-flex align-items-center gap-3">
                        <i class="bi bi-lightning-charge-fill fs-5 text-warning"></i>
                        <div class="small">
                            <div class="fw-semibold">Transaksi POS &amp; Multi-Satuan</div>
                            <div class="text-white-50">Konversi otomatis dus ke buah dengan validasi stok real-time.</div>
                        </div>
                    </div>
                    <div class="login-feature-item d-flex align-items-center gap-3">
                        <i class="bi bi-graph-up-arrow fs-5 text-info"></i>
                        <div class="small">
                            <div class="fw-semibold">HPP &amp; Laba Rugi Akurat</div>
                            <div class="text-white-50">Perhitungan biaya rata-rata bergerak dan jejak audit lengkap.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="position-relative small text-white-50" style="z-index:1;">
                &copy; <?= date('Y') ?> UD Sumber Rejeki &bull; Sistem Informasi Penjualan &amp; Keuangan
            </div>
        </div>

        <!-- Panel Kanan: Form Login -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center p-3 p-sm-5">
            <div class="login-form-card p-4 p-sm-5">
                <!-- Header Mobile -->
                <div class="d-flex d-lg-none align-items-center gap-2 mb-4">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                        <i class="bi bi-cart3 fs-5"></i>
                    </div>
                    <div>
                        <div class="fw-bold text-primary lh-1">UD Sumber Rejeki</div>
                        <div class="small text-muted">Sistem Kasir &amp; Keuangan</div>
                    </div>
                </div>

                <div class="mb-4">
                    <h4 class="fw-bold mb-1">Selamat Datang</h4>
                    <p class="text-muted small mb-0">Silakan masuk menggunakan akun yang terdaftar.</p>
                </div>

                <?= $this->include('partials/flash_messages') ?>

                <form action="<?= site_url('login') ?>" method="post" id="loginForm">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="login" class="form-label small fw-semibold">Username atau Email</label>
                        <div class="input-group login-input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="login" name="login"
                                   value="<?= esc(old('login')) ?>" placeholder="Contoh: kasir" autocomplete="username" required autofocus>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
                        <div class="input-group login-input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control border-end-0" id="password" name="password"
                                   placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                            <button type="button" class="btn btn-outline-secondary border-start-0" id="togglePassword"
                                    style="border-color:#e2e8f0;" title="Tampilkan/Sembunyikan Kata Sandi">
                                <i class="bi bi-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2"
                            id="loginSubmitBtn" style="border-radius:10px;height:44px;">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Masuk ke Sistem</span>
                    </button>
                </form>

                <?php if (ENVIRONMENT === 'development'): ?>
                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-semibold text-muted"><i class="bi bi-lightning me-1"></i>Isi Cepat Akun Uji (Dev)</span>
                        <span class="badge bg-light text-muted border" style="font-size:0.68rem;">pw: password123</span>
                    </div>
                    <div class="row g-2">
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 quick-fill-btn" data-user="pemilik">Pemilik</button>
                        </div>
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 quick-fill-btn" data-user="admin">Admin</button>
                        </div>
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm w-100 quick-fill-btn" data-user="kasir">Kasir</button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pwdInput = document.getElementById('password');
    const toggleBtn = document.getElementById('togglePassword');
    const toggleIcon = document.getElementById('togglePasswordIcon');

    if (toggleBtn && pwdInput) {
        toggleBtn.addEventListener('click', function () {
            const isHidden = pwdInput.type === 'password';
            pwdInput.type = isHidden ? 'text' : 'password';
            toggleIcon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }

    const form = document.getElementById('loginForm');
    const submitBtn = document.getElementById('loginSubmitBtn');
    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span><span>Memproses...</span>';
        });
    }

    document.querySelectorAll('.quick-fill-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('login').value = this.dataset.user;
            pwdInput.value = 'password123';
            pwdInput.focus();
        });
    });
});
</script>
<?= $this->endSection() ?>
