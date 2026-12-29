<?php
$uri = trim(uri_string(), '/');
$isActive = static function (string $prefix) use ($uri): string {
    if ($prefix === 'dashboard' && ($uri === '' || $uri === 'dashboard')) {
        return 'active';
    }
    return ($uri === $prefix || str_starts_with($uri, $prefix . '/')) ? 'active' : '';
};
$inGroup = static function (array $prefixes) use ($uri): bool {
    foreach ($prefixes as $prefix) {
        if ($uri === $prefix || str_starts_with($uri, $prefix . '/')) {
            return true;
        }
    }
    return false;
};

$invOpen    = $inGroup(['persediaan/stok', 'persediaan/mutasi', 'persediaan/opname']);
$finOpen    = $inGroup(['utang', 'keuangan']);
$masterOpen = $inGroup(['master']);
$reportOpen = $inGroup(['laporan']);
$adminOpen  = $inGroup(['pengguna', 'audit-log', 'pengaturan']);
?>
<aside class="app-sidebar" id="appSidebar">
    <!-- Brand Header (Figma Style) -->
    <div class="sidebar-brand">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <div class="sidebar-brand-icon">
                <i class="bi bi-cart3"></i>
            </div>
            <div class="text-truncate">
                <div class="brand-title text-truncate">UD Sumber Rejeki</div>
                <div class="brand-subtitle">Sistem Kasir &amp; Keuangan</div>
            </div>
        </div>
        <button type="button" class="sidebar-collapse-btn flex-shrink-0" id="sidebarCollapseBtn" title="Sembunyikan Sidebar">
            <i class="bi bi-chevron-double-left"></i>
        </button>
    </div>

    <!-- Scrollable Menu -->
    <div class="sidebar-scroll">
        <nav class="nav flex-column sidebar-nav">
            <a class="nav-link <?= $isActive('dashboard') ?>" href="<?= site_url('dashboard') ?>">
                <i class="bi bi-grid-1x2"></i><span>Dashboard</span>
            </a>

            <?php if (has_role(['kasir', 'admin'])): ?>
            <a class="nav-link <?= $isActive('pos') ?>" href="<?= site_url('pos') ?>">
                <i class="bi bi-cart3"></i><span><?= has_role('kasir') ? 'Kasir (POS)' : 'Simulasi POS' ?></span>
            </a>
            <?php endif; ?>

            <a class="nav-link <?= $isActive('kasir/shift') ?>" href="<?= site_url('kasir/shift') ?>">
                <i class="bi bi-clock"></i><span>Shift Kasir</span>
            </a>

            <a class="nav-link <?= $isActive('penjualan') ?>" href="<?= site_url('penjualan') ?>">
                <i class="bi bi-clock-history"></i><span>Riwayat Transaksi</span>
            </a>

            <?php if (has_role(['pemilik', 'admin'])): ?>
            <a class="nav-link <?= $isActive('pembelian') ?>" href="<?= site_url('pembelian') ?>">
                <i class="bi bi-bag-plus"></i><span>Pembelian</span>
            </a>
            <?php endif; ?>

            <a class="nav-link <?= $isActive('retur') ?>" href="<?= site_url('retur') ?>">
                <i class="bi bi-arrow-return-left"></i><span>Retur &amp; Koreksi</span>
            </a>

            <a class="nav-link <?= $isActive('piutang') ?>" href="<?= site_url('piutang') ?>">
                <i class="bi bi-wallet2"></i><span>Piutang</span>
            </a>

            <div class="sidebar-section">Kelola</div>

            <!-- Persediaan -->
            <button class="sidebar-group-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#grpInventory" aria-expanded="<?= $invOpen ? 'true' : 'false' ?>">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-box-seam" style="width:1.15rem;text-align:center;"></i>Barang &amp; Stok</span>
                <i class="bi bi-chevron-right group-chevron"></i>
            </button>
            <div class="collapse sidebar-submenu <?= $invOpen ? 'show' : '' ?>" id="grpInventory">
                <a class="nav-link <?= $isActive('persediaan/stok') ?>" href="<?= site_url('persediaan/stok') ?>">Stok Barang</a>
                <a class="nav-link <?= $isActive('persediaan/mutasi') ?>" href="<?= site_url('persediaan/mutasi') ?>">Mutasi Stok</a>
                <?php if (has_role(['pemilik', 'admin'])): ?>
                <a class="nav-link <?= $isActive('persediaan/opname') ?>" href="<?= site_url('persediaan/opname') ?>">Stok Opname</a>
                <?php endif; ?>
            </div>

            <?php if (has_role(['pemilik', 'admin'])): ?>
            <!-- Keuangan -->
            <button class="sidebar-group-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#grpFinance" aria-expanded="<?= $finOpen ? 'true' : 'false' ?>">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-cash-stack" style="width:1.15rem;text-align:center;"></i>Keuangan</span>
                <i class="bi bi-chevron-right group-chevron"></i>
            </button>
            <div class="collapse sidebar-submenu <?= $finOpen ? 'show' : '' ?>" id="grpFinance">
                <a class="nav-link <?= $isActive('utang') ?>" href="<?= site_url('utang') ?>">Utang Pemasok</a>
                <a class="nav-link <?= $isActive('keuangan/kas') ?>" href="<?= site_url('keuangan/kas') ?>">Buku Kas</a>
                <a class="nav-link <?= $isActive('keuangan/biaya') ?>" href="<?= site_url('keuangan/biaya') ?>">Pengeluaran / Biaya</a>
                <a class="nav-link <?= $isActive('keuangan/periode') ?>" href="<?= site_url('keuangan/periode') ?>">Periode Akuntansi</a>
            </div>
            <?php endif; ?>

            <!-- Master Data -->
            <button class="sidebar-group-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#grpMaster" aria-expanded="<?= $masterOpen ? 'true' : 'false' ?>">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-collection" style="width:1.15rem;text-align:center;"></i>Master Data</span>
                <i class="bi bi-chevron-right group-chevron"></i>
            </button>
            <div class="collapse sidebar-submenu <?= $masterOpen ? 'show' : '' ?>" id="grpMaster">
                <a class="nav-link <?= $isActive('master/produk') ?>" href="<?= site_url('master/produk') ?>">Data Barang</a>
                <?php if (has_role(['pemilik', 'admin'])): ?>
                <a class="nav-link <?= $isActive('master/pemasok') ?>" href="<?= site_url('master/pemasok') ?>">Pemasok</a>
                <?php endif; ?>
                <a class="nav-link <?= $isActive('master/pelanggan') ?>" href="<?= site_url('master/pelanggan') ?>">Pelanggan</a>
            </div>

            <?php if (has_role(['pemilik', 'admin'])): ?>
            <!-- Laporan -->
            <button class="sidebar-group-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#grpReports" aria-expanded="<?= $reportOpen ? 'true' : 'false' ?>">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-bar-chart" style="width:1.15rem;text-align:center;"></i>Laporan</span>
                <i class="bi bi-chevron-right group-chevron"></i>
            </button>
            <div class="collapse sidebar-submenu <?= $reportOpen ? 'show' : '' ?>" id="grpReports">
                <a class="nav-link <?= $isActive('laporan/laba-rugi') ?>" href="<?= site_url('laporan/laba-rugi') ?>">Laba Rugi</a>
                <a class="nav-link <?= $isActive('laporan/penjualan') ?>" href="<?= site_url('laporan/penjualan') ?>">Penjualan</a>
                <a class="nav-link <?= $isActive('laporan/pembelian') ?>" href="<?= site_url('laporan/pembelian') ?>">Pembelian</a>
                <a class="nav-link <?= $isActive('laporan/stok') ?>" href="<?= site_url('laporan/stok') ?>">Persediaan</a>
                <a class="nav-link <?= $isActive('laporan/utang-piutang') ?>" href="<?= site_url('laporan/utang-piutang') ?>">Utang &amp; Piutang</a>
                <a class="nav-link <?= $isActive('laporan/kas') ?>" href="<?= site_url('laporan/kas') ?>">Arus Kas</a>
            </div>
            <?php endif; ?>

            <?php if (has_role('pemilik')): ?>
            <!-- Pengaturan -->
            <button class="sidebar-group-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#grpAdmin" aria-expanded="<?= $adminOpen ? 'true' : 'false' ?>">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-gear" style="width:1.15rem;text-align:center;"></i>Pengaturan</span>
                <i class="bi bi-chevron-right group-chevron"></i>
            </button>
            <div class="collapse sidebar-submenu <?= $adminOpen ? 'show' : '' ?>" id="grpAdmin">
                <a class="nav-link <?= $isActive('pengguna') ?>" href="<?= site_url('pengguna') ?>">Pengguna &amp; Akses</a>
                <a class="nav-link <?= $isActive('audit-log') ?>" href="<?= site_url('audit-log') ?>">Audit Log</a>
                <a class="nav-link <?= $isActive('pengaturan/backup') ?>" href="<?= site_url('pengaturan/backup') ?>">Backup Database</a>
            </div>
            <?php endif; ?>
        </nav>
    </div>

    <!-- Sidebar Footer (Figma: Mode Tampilan + Keluar) -->
    <div class="sidebar-footer">
        <div class="sidebar-mode-row">
            <span class="d-flex align-items-center gap-2">
                <i class="bi bi-lamp"></i> Mode Tampilan
            </span>
            <button type="button" class="sidebar-collapse-btn" id="themeToggleBtn" title="Ganti Tema Terang/Gelap">
                <i class="bi bi-moon-fill" id="themeToggleIcon"></i>
            </button>
        </div>

        <form action="<?= site_url('logout') ?>" method="post" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="sidebar-logout-btn" onclick="return confirm('Keluar dari sistem?')">
                <i class="bi bi-box-arrow-left"></i>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
