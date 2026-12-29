<?php
$user = current_user();
$name = (string) ($user['full_name'] ?? 'Pengguna');
$initials = '';
foreach (preg_split('/\s+/', trim($name)) as $part) {
    if ($part !== '') {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    if (strlen($initials) >= 2) {
        break;
    }
}
?>
<header class="app-topbar d-flex align-items-center justify-content-between gap-2 no-print">
    <div class="d-flex align-items-center gap-3 min-w-0">
        <button type="button" class="topbar-icon-btn flex-shrink-0" id="sidebarToggle" aria-label="Toggle Menu" title="Buka/Tutup Sidebar">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="min-w-0">
            <h4 class="mb-0 fw-bold lh-sm text-truncate"><?= esc($title ?? 'Dashboard') ?></h4>
            <div class="text-muted small d-none d-md-block">UD Sumber Rejeki — Toko Bahan Bangunan</div>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        <?php if (has_role('kasir') && trim(uri_string(), '/') !== 'pos'): ?>
        <a href="<?= site_url('pos') ?>" class="btn btn-primary btn-sm fw-semibold px-3 py-2 d-none d-sm-inline-flex align-items-center gap-1" style="border-radius:10px;">
            <i class="bi bi-cart-plus"></i> Kasir
        </a>
        <?php endif; ?>

        <a href="<?= site_url('persediaan/stok') ?>" class="topbar-icon-btn d-none d-sm-inline-flex" title="Cek Stok &amp; Peringatan">
            <i class="bi bi-bell fs-5"></i>
        </a>

        <div class="topbar-pill d-none d-md-inline-flex flex-column align-items-start py-1 px-3" style="line-height:1.25;">
            <span class="text-muted" style="font-size:0.68rem;">Waktu</span>
            <span class="fw-semibold" style="font-size:0.78rem;" id="liveClockWib"><?= date('H:i:s') ?> WIB</span>
        </div>

        <div class="topbar-pill py-1 px-2 px-sm-3">
            <div class="user-avatar-circle"><?= esc($initials ?: 'U') ?></div>
            <div class="d-none d-sm-block" style="line-height:1.2;">
                <div class="fw-semibold" style="font-size:0.8rem;"><?= esc($name) ?></div>
                <div class="text-muted" style="font-size:0.7rem;"><?= esc($user['role_name'] ?? '-') ?></div>
            </div>
        </div>
    </div>
</header>
