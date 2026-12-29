<?php
$uri = trim(uri_string(), '/');
$tabs = [];

if (str_starts_with($uri, 'master/')) {
    $tabs[] = ['url' => 'master/produk', 'label' => 'Barang', 'icon' => 'bi-box-seam'];
    if (has_role(['pemilik', 'admin'])) {
        $tabs[] = ['url' => 'master/pemasok', 'label' => 'Pemasok', 'icon' => 'bi-truck'];
    }
    $tabs[] = ['url' => 'master/pelanggan', 'label' => 'Pelanggan', 'icon' => 'bi-people'];
} elseif (str_starts_with($uri, 'persediaan/')) {
    $tabs[] = ['url' => 'persediaan/stok', 'label' => 'Stok Barang', 'icon' => 'bi-boxes'];
    $tabs[] = ['url' => 'persediaan/mutasi', 'label' => 'Mutasi Stok', 'icon' => 'bi-arrow-left-right'];
    if (has_role(['pemilik', 'admin'])) {
        $tabs[] = ['url' => 'persediaan/opname', 'label' => 'Stok Opname', 'icon' => 'bi-clipboard-check'];
    }
} elseif (has_role(['pemilik', 'admin']) && (str_starts_with($uri, 'keuangan/') || $uri === 'utang' || str_starts_with($uri, 'utang/'))) {
    $tabs[] = ['url' => 'keuangan/kas', 'label' => 'Buku Kas', 'icon' => 'bi-cash-stack'];
    $tabs[] = ['url' => 'keuangan/biaya', 'label' => 'Biaya', 'icon' => 'bi-journal-minus'];
    $tabs[] = ['url' => 'utang', 'label' => 'Utang Pemasok', 'icon' => 'bi-credit-card'];
    $tabs[] = ['url' => 'piutang', 'label' => 'Piutang', 'icon' => 'bi-wallet2'];
    $tabs[] = ['url' => 'keuangan/periode', 'label' => 'Periode', 'icon' => 'bi-calendar-check'];
} elseif (has_role(['pemilik', 'admin']) && str_starts_with($uri, 'laporan/')) {
    $tabs = [
        ['url' => 'laporan/laba-rugi', 'label' => 'Laba Rugi', 'icon' => 'bi-file-earmark-bar-graph'],
        ['url' => 'laporan/penjualan', 'label' => 'Penjualan', 'icon' => 'bi-graph-up'],
        ['url' => 'laporan/pembelian', 'label' => 'Pembelian', 'icon' => 'bi-graph-down'],
        ['url' => 'laporan/stok', 'label' => 'Persediaan', 'icon' => 'bi-clipboard-data'],
        ['url' => 'laporan/utang-piutang', 'label' => 'Utang/Piutang', 'icon' => 'bi-journal-text'],
        ['url' => 'laporan/kas', 'label' => 'Arus Kas', 'icon' => 'bi-cash-coin'],
    ];
}
?>
<?php if (!empty($tabs)): ?>
<ul class="nav module-tabs flex-nowrap overflow-auto no-print">
    <?php foreach ($tabs as $tab): ?>
        <?php $active = ($uri === $tab['url'] || str_starts_with($uri, $tab['url'] . '/')) ? 'active' : ''; ?>
        <li class="nav-item">
            <a class="nav-link text-nowrap <?= $active ?>" href="<?= site_url($tab['url']) ?>">
                <i class="bi <?= esc($tab['icon']) ?> me-1"></i><?= esc($tab['label']) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
