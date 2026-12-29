<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$isEdit      = !empty($product);
$defaultCode = $isEdit ? ($product['code'] ?? '') : ($nextCode ?? '');
?>
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">

<div class="mb-3">
    <a href="<?= site_url('master/produk') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<div class="card card-clean">
    <div class="card-header bg-white py-3 fw-semibold">
        <?= $isEdit ? 'Edit Data Barang' : 'Tambah Barang Baru' ?>
    </div>
    <div class="card-body">
        <form action="<?= $isEdit ? site_url('master/produk/update/' . $product['id']) : site_url('master/produk/simpan') ?>" method="post" id="productForm">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">
                        Kode / SKU
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Kode unik barang. Dibuat otomatis (misal BRG-004), tetapi tetap bisa disesuaikan jika perlu."></i>
                    </label>
                    <input type="text" name="code" class="form-control" value="<?= esc(old('code', $defaultCode)) ?>" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">
                        Nama Barang
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Nama lengkap barang beserta ukuran/merek agar mudah dicari saat transaksi kasir."></i>
                    </label>
                    <input type="text" name="name" class="form-control" value="<?= esc(old('name', $product['name'] ?? '')) ?>" placeholder="Contoh: Semen Tiga Roda 50kg" required>
                </div>

                <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">
                            Kategori
                            <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                               title="Kelompok jenis barang untuk memudahkan filter di katalog kasir dan laporan stok."></i>
                        </label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                data-bs-toggle="modal" data-bs-target="#quickAddCategoryModal" style="font-size:0.78rem;">
                            <i class="bi bi-tags me-1"></i>Kelola / Tambah Kategori
                        </button>
                    </div>
                    <select name="category_id" id="categorySelect" class="form-select" required>
                        <option value="">-- Cari / Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (string) old('category_id', $product['category_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>>
                                <?= esc($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">
                            Satuan Dasar
                            <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                               title="Satuan terkecil untuk mencatat stok dan biaya rata-rata (contoh: Buah/pcs, Sak, Kaleng)."></i>
                        </label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                data-bs-toggle="modal" data-bs-target="#quickAddUnitModal" style="font-size:0.78rem;">
                            <i class="bi bi-rulers me-1"></i>Kelola / Tambah Satuan
                        </button>
                    </div>
                    <select name="base_unit_id" id="baseUnitSelect" class="form-select" required>
                        <option value="">-- Cari / Pilih Satuan Dasar --</option>
                        <?php foreach ($units as $unit): ?>
                            <option value="<?= $unit['id'] ?>" data-code="<?= esc(strtolower($unit['code'])) ?>"
                                <?= (string) old('base_unit_id', $product['base_unit_id'] ?? '') === (string) $unit['id'] ? 'selected' : '' ?>>
                                <?= esc($unit['name']) ?> (<?= esc($unit['code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">
                        Harga Jual (Satuan Dasar)
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Harga jual standar per 1 satuan dasar di kasir. Tekan panah atas/bawah untuk kelipatan Rp 1.000."></i>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="hidden" name="sell_price" id="sellPriceRaw" value="<?= (int) round((float) old('sell_price', $product['sell_price'] ?? 0)) ?>">
                        <input type="text" inputmode="numeric" class="form-control text-end fw-semibold js-rupiah-input"
                               data-target="sellPriceRaw" data-step="1000"
                               value="<?= (int) round((float) old('sell_price', $product['sell_price'] ?? 0)) ?>" required>
                    </div>
                </div>

                <?php if (!$isEdit): ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">
                        Stok Awal
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Isi 0 jika barang baru akan dibeli lewat menu Pembelian. Jika diisi > 0, kolom Harga Modal Awal akan muncul otomatis."></i>
                    </label>
                    <input type="number" step="1" min="0" name="stock_qty" id="stockQtyInput" class="form-control js-qty-input" value="<?= esc((float) old('stock_qty', 0)) ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">
                        Stok Minimum
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Batas pengingat stok menipis. Jika stok saat ini <= nilai ini, barang akan muncul di peringatan Dashboard."></i>
                    </label>
                    <input type="number" step="1" min="0" name="min_stock" class="form-control js-qty-input" value="<?= esc((float) old('min_stock', $product['min_stock'] ?? 0)) ?>">
                </div>

                <div class="col-md-4 d-none" id="avgCostWrap">
                    <label class="form-label small fw-semibold">
                        Harga Modal Awal (per Satuan)
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Harga beli/modal per 1 satuan dasar untuk stok awal yang sudah ada di gudang. Otomatis diperbarui saat ada Pembelian baru."></i>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="hidden" name="avg_cost" id="avgCostRaw" value="<?= (int) round((float) old('avg_cost', 0)) ?>">
                        <input type="text" inputmode="numeric" id="avgCostDisplay" class="form-control text-end fw-semibold js-rupiah-input"
                               data-target="avgCostRaw" data-step="1000"
                               value="<?= (int) round((float) old('avg_cost', 0)) ?>">
                    </div>
                </div>
                <?php else: ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">
                        Stok Minimum
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Batas pengingat stok menipis. Jika stok saat ini <= nilai ini, barang akan muncul di peringatan Dashboard."></i>
                    </label>
                    <input type="number" step="1" min="0" name="min_stock" class="form-control js-qty-input" value="<?= esc((float) old('min_stock', $product['min_stock'] ?? 0)) ?>">
                </div>
                <?php endif; ?>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                               <?= old('is_active', $product['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">
                            Barang Aktif
                            <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                               title="Nonaktifkan jika barang sudah tidak dijual lagi agar tidak muncul di katalog Kasir (POS)."></i>
                        </label>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                <h6 class="fw-semibold mb-0">
                    Konversi Satuan Transaksi (Opsional)
                    <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                       title="Gunakan jika barang ini juga dibeli/dijual dalam satuan lebih besar, misalnya 1 Dus = 6 Buah."></i>
                </h6>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#quickAddUnitModal">
                        <i class="bi bi-rulers me-1"></i>Satuan Baru
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addConvRow">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Konversi
                    </button>
                </div>
            </div>
            <p class="small text-muted">Contoh: 1 <strong>Dus</strong> = <strong>6</strong> satuan dasar (Buah).</p>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle" id="convTable" data-no-interactive="true">
                    <thead>
                        <tr>
                            <th>Satuan Transaksi</th>
                            <th style="width:200px;">
                                Faktor Konversi
                                <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                                   title="Jumlah satuan dasar dalam 1 satuan ini (contoh: isi 6 jika 1 Dus = 6 Buah)."></i>
                            </th>
                            <th style="width:230px;">
                                Harga Jual Khusus
                                <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                                   title="Opsional. Kosongkan jika harga jualnya otomatis dikalikan faktor konversi."></i>
                            </th>
                            <th style="width:70px;" class="text-center">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($conversions as $i => $conv): ?>
                        <?php $convPrice = isset($conv['sell_price']) && $conv['sell_price'] !== null ? (int) round((float) $conv['sell_price']) : ''; ?>
                        <tr>
                            <td>
                                <select name="conv_unit_id[]" class="form-select form-select-sm conv-unit-select">
                                    <option value="">-- Pilih --</option>
                                    <?php foreach ($units as $unit): ?>
                                        <option value="<?= $unit['id'] ?>" <?= (int) $conv['unit_id'] === (int) $unit['id'] ? 'selected' : '' ?>>
                                            <?= esc($unit['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" step="1" min="1" name="conv_factor[]" class="form-control form-control-sm" value="<?= esc((float) $conv['conversion_factor']) ?>"></td>
                            <td>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Rp</span>
                                    <input type="hidden" name="conv_sell_price[]" id="convPriceRaw_<?= $i ?>" value="<?= esc($convPrice) ?>">
                                    <input type="text" inputmode="numeric" class="form-control text-end js-rupiah-input"
                                           data-target="convPriceRaw_<?= $i ?>" data-allow-empty="1" data-step="1000"
                                           value="<?= esc($convPrice) ?>" placeholder="Opsional">
                                </div>
                            </td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-conv"><i class="bi bi-trash"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <hr class="my-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                <h6 class="fw-semibold mb-0">
                    Harga Bertingkat / Grosir (Opsional)
                    <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                       title="Harga per satuan dasar otomatis turun di Kasir (POS) jika jumlah beli mencapai minimal qty."></i>
                </h6>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addTierRow">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Tingkat Harga
                </button>
            </div>
            <p class="small text-muted">Contoh: Beli minimal <strong>10</strong> satuan dasar, harga menjadi <strong>Rp 65.000</strong>.</p>

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle" id="tierTable" data-no-interactive="true">
                    <thead>
                        <tr>
                            <th style="width:220px;">Minimal Qty (Satuan Dasar)</th>
                            <th>Harga Grosir per Satuan Dasar</th>
                            <th style="width:70px;" class="text-center">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($priceTiers ?? []) as $ti => $tier): ?>
                        <?php $tPrice = (int) round((float) $tier['price']); ?>
                        <tr>
                            <td><input type="number" step="1" min="2" name="tier_min_qty[]" class="form-control form-control-sm" value="<?= esc((float) $tier['min_qty']) ?>"></td>
                            <td>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Rp</span>
                                    <input type="hidden" name="tier_price[]" id="tierPriceRaw_<?= $ti ?>" value="<?= $tPrice ?>">
                                    <input type="text" inputmode="numeric" class="form-control text-end js-rupiah-input"
                                           data-target="tierPriceRaw_<?= $ti ?>" data-step="1000" value="<?= $tPrice ?>">
                                </div>
                            </td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-tier"><i class="bi bi-trash"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                <a href="<?= site_url('master/produk') ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<!-- Modal Kelola & Tambah Kategori -->
<div class="modal fade" id="quickAddCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-tags me-2 text-primary"></i>Kelola Kategori Barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="quickCategoryForm" class="border rounded-3 p-3 bg-light mb-3">
                    <?= csrf_field() ?>
                    <div class="fw-semibold small mb-2">Tambah Kategori Baru</div>
                    <div class="alert alert-danger small py-2 d-none" id="quickCatErr"></div>
                    <div class="row g-2">
                        <div class="col-md-3">
                            <input type="text" name="code" class="form-control form-control-sm" placeholder="Kode (otomatis)">
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="name" class="form-control form-control-sm" required placeholder="Nama Kategori *">
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="description" class="form-control form-control-sm" placeholder="Keterangan (opsional)">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100" id="quickCatSubmit">Simpan</button>
                        </div>
                    </div>
                </form>

                <div class="fw-semibold small mb-2">Daftar Kategori Tersedia</div>
                <div class="table-responsive" style="max-height:240px;overflow-y:auto;">
                    <table class="table table-sm table-bordered align-middle small mb-0" data-no-interactive="true" id="modalCategoryTable">
                        <thead><tr><th style="width:110px;">Kode</th><th>Nama Kategori</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><code><?= esc($cat['code']) ?></code></td>
                                <td class="fw-medium"><?= esc($cat['name']) ?></td>
                                <td class="text-muted"><?= esc($cat['description'] ?? '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Kelola & Tambah Satuan -->
<div class="modal fade" id="quickAddUnitModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-rulers me-2 text-primary"></i>Kelola Satuan Barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="quickUnitForm" class="border rounded-3 p-3 bg-light mb-3">
                    <?= csrf_field() ?>
                    <div class="fw-semibold small mb-2">Tambah Satuan Baru</div>
                    <div class="alert alert-danger small py-2 d-none" id="quickUnitErr"></div>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <input type="text" name="code" class="form-control form-control-sm" placeholder="Kode (otomatis jika kosong)">
                        </div>
                        <div class="col-md-5">
                            <input type="text" name="name" class="form-control form-control-sm" required placeholder="Nama Satuan (mis. Meter) *">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary btn-sm w-100" id="quickUnitSubmit">Simpan</button>
                        </div>
                    </div>
                </form>

                <div class="fw-semibold small mb-2">Daftar Satuan Tersedia</div>
                <div class="table-responsive" style="max-height:240px;overflow-y:auto;">
                    <table class="table table-sm table-bordered align-middle small mb-0" data-no-interactive="true" id="modalUnitTable">
                        <thead><tr><th style="width:130px;">Kode</th><th>Nama Satuan</th></tr></thead>
                        <tbody>
                            <?php foreach ($units as $unit): ?>
                            <tr>
                                <td><code><?= esc($unit['code']) ?></code></td>
                                <td class="fw-medium"><?= esc($unit['name']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const unitList = <?= json_encode(array_map(static fn($u) => [
        'id'   => (int) $u['id'],
        'code' => strtolower((string) $u['code']),
        'name' => (string) $u['name'],
    ], $units)) ?>;

    const categoryTom = new TomSelect('#categorySelect', {
        create: false,
        sortField: { field: 'text', direction: 'asc' }
    });
    const baseUnitTom = new TomSelect('#baseUnitSelect', {
        create: false,
        sortField: { field: 'text', direction: 'asc' }
    });

    const baseUnitSelect = document.getElementById('baseUnitSelect');
    const tbody = document.querySelector('#convTable tbody');
    let convCounter = <?= count($conversions) ?>;

    function syncQtyStep() {
        const selectedId = parseInt(baseUnitSelect.value, 10);
        const found = unitList.find(u => u.id === selectedId);
        const code = found ? found.code : '';
        const step = (code === 'kg' || code === 'm') ? '0.1' : '1';
        document.querySelectorAll('.js-qty-input').forEach(el => {
            el.step = step;
        });
    }
    baseUnitSelect.addEventListener('change', syncQtyStep);
    syncQtyStep();

    const stockQtyInput = document.getElementById('stockQtyInput');
    const avgCostWrap = document.getElementById('avgCostWrap');
    const avgCostRaw = document.getElementById('avgCostRaw');
    const avgCostDisplay = document.getElementById('avgCostDisplay');
    if (stockQtyInput && avgCostWrap) {
        function toggleAvgCost() {
            const hasStock = (parseFloat(stockQtyInput.value) || 0) > 0;
            avgCostWrap.classList.toggle('d-none', !hasStock);
            if (!hasStock && avgCostRaw && avgCostDisplay) {
                avgCostRaw.value = 0;
                avgCostDisplay.value = '0';
            }
        }
        stockQtyInput.addEventListener('input', toggleAvgCost);
        toggleAvgCost();
    }

    function buildUnitOptionsHtml() {
        return '<option value="">-- Pilih --</option>' +
            unitList.map(u => `<option value="${u.id}">${u.name}</option>`).join('');
    }

    document.getElementById('addConvRow').addEventListener('click', function () {
        const idx = convCounter++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="conv_unit_id[]" class="form-select form-select-sm conv-unit-select">${buildUnitOptionsHtml()}</select></td>
            <td><input type="number" step="1" min="1" name="conv_factor[]" class="form-control form-control-sm" placeholder="mis. 6"></td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">Rp</span>
                    <input type="hidden" name="conv_sell_price[]" id="convPriceRaw_${idx}" value="">
                    <input type="text" inputmode="numeric" class="form-control text-end js-rupiah-input"
                           data-target="convPriceRaw_${idx}" data-allow-empty="1" data-step="1000" value="" placeholder="Opsional">
                </div>
            </td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-conv"><i class="bi bi-trash"></i></button></td>
        `;
        tbody.appendChild(tr);
        if (window.initRupiahInput) {
            tr.querySelectorAll('.js-rupiah-input').forEach(window.initRupiahInput);
        }
    });

    tbody.addEventListener('click', function (e) {
        if (e.target.closest('.remove-conv')) {
            e.target.closest('tr').remove();
        }
    });

    const tierTbody = document.querySelector('#tierTable tbody');
    let tierCounter = <?= count($priceTiers ?? []) ?>;
    document.getElementById('addTierRow').addEventListener('click', function () {
        const idx = tierCounter++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="number" step="1" min="2" name="tier_min_qty[]" class="form-control form-control-sm" placeholder="mis. 10"></td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">Rp</span>
                    <input type="hidden" name="tier_price[]" id="tierPriceRaw_${idx}" value="0">
                    <input type="text" inputmode="numeric" class="form-control text-end js-rupiah-input"
                           data-target="tierPriceRaw_${idx}" data-step="1000" value="0">
                </div>
            </td>
            <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger remove-tier"><i class="bi bi-trash"></i></button></td>
        `;
        tierTbody.appendChild(tr);
        if (window.initRupiahInput) {
            tr.querySelectorAll('.js-rupiah-input').forEach(window.initRupiahInput);
        }
    });
    tierTbody.addEventListener('click', function (e) {
        if (e.target.closest('.remove-tier')) {
            e.target.closest('tr').remove();
        }
    });

    function refreshAllCsrf(newHash) {
        if (!newHash) return;
        document.querySelectorAll('input[name="<?= csrf_token() ?>"]').forEach(el => {
            el.value = newHash;
        });
    }

    // Quick-Add Kategori AJAX
    const quickCatForm = document.getElementById('quickCategoryForm');
    const quickCatErr = document.getElementById('quickCatErr');
    quickCatForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        quickCatErr.classList.add('d-none');
        const btn = document.getElementById('quickCatSubmit');
        btn.disabled = true;

        try {
            const res = await fetch('<?= site_url('master/kategori/simpan-ajax') ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(quickCatForm)
            });
            const data = await res.json();
            refreshAllCsrf(data.csrf_hash);

            if (!res.ok || !data.ok) {
                quickCatErr.textContent = data.message || 'Gagal menambah kategori.';
                quickCatErr.classList.remove('d-none');
                return;
            }

            categoryTom.addOption({ value: String(data.item.id), text: data.item.name });
            categoryTom.setValue(String(data.item.id));
            const catTbody = document.querySelector('#modalCategoryTable tbody');
            if (catTbody) {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td><code>${data.item.code}</code></td><td class="fw-medium">${data.item.name}</td><td class="text-muted">-</td>`;
                catTbody.appendChild(tr);
            }
            quickCatForm.reset();
            bootstrap.Modal.getInstance(document.getElementById('quickAddCategoryModal')).hide();
        } catch (err) {
            quickCatErr.textContent = 'Terjadi kesalahan jaringan.';
            quickCatErr.classList.remove('d-none');
        } finally {
            btn.disabled = false;
        }
    });

    // Quick-Add Satuan AJAX
    const quickUnitForm = document.getElementById('quickUnitForm');
    const quickUnitErr = document.getElementById('quickUnitErr');
    quickUnitForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        quickUnitErr.classList.add('d-none');
        const btn = document.getElementById('quickUnitSubmit');
        btn.disabled = true;

        try {
            const res = await fetch('<?= site_url('master/satuan/simpan-ajax') ?>', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(quickUnitForm)
            });
            const data = await res.json();
            refreshAllCsrf(data.csrf_hash);

            if (!res.ok || !data.ok) {
                quickUnitErr.textContent = data.message || 'Gagal menambah satuan.';
                quickUnitErr.classList.remove('d-none');
                return;
            }

            unitList.push({ id: data.item.id, code: data.item.code, name: data.item.name });
            baseUnitTom.addOption({ value: String(data.item.id), text: `${data.item.name} (${data.item.code})` });
            baseUnitTom.setValue(String(data.item.id));
            syncQtyStep();

            // Update conversion dropdowns already on the page
            document.querySelectorAll('.conv-unit-select').forEach(sel => {
                const o = document.createElement('option');
                o.value = data.item.id;
                o.textContent = data.item.name;
                sel.appendChild(o);
            });

            const unitTbody = document.querySelector('#modalUnitTable tbody');
            if (unitTbody) {
                const tr = document.createElement('tr');
                tr.innerHTML = `<td><code>${data.item.code}</code></td><td class="fw-medium">${data.item.name}</td>`;
                unitTbody.appendChild(tr);
            }

            quickUnitForm.reset();
            bootstrap.Modal.getInstance(document.getElementById('quickAddUnitModal')).hide();
        } catch (err) {
            quickUnitErr.textContent = 'Terjadi kesalahan jaringan.';
            quickUnitErr.classList.remove('d-none');
        } finally {
            btn.disabled = false;
        }
    });
});
</script>
<?= $this->endSection() ?>
