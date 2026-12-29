<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <form method="get" class="d-flex flex-wrap gap-2 filter-form">
        <input type="text" name="q" value="<?= esc($search) ?>" class="form-control form-control-sm" placeholder="Cari kode / nama barang..." style="width:220px;">
        <select name="category_id" class="form-select form-select-sm" style="width:180px;">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $catId === (int) $cat['id'] ? 'selected' : '' ?>><?= esc($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Filter</button>
    </form>
    <?php if (has_role('admin')): ?>
    <a href="<?= site_url('pembelian/tambah?low_stock=1') ?>" class="btn btn-sm btn-outline-danger">
        <i class="bi bi-bag-plus me-1"></i>Buat PO Stok Menipis
    </a>
    <?php endif; ?>
</div>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Satuan Dasar</th>
                    <th class="text-end">Stok Saat Ini</th>
                    <th class="text-end">Stok Min</th>
                    <?php if (has_role(['pemilik', 'admin'])): ?>
                    <th class="text-end">Biaya Rata-rata</th>
                    <th class="text-end">Nilai Persediaan</th>
                    <?php endif; ?>
                    <th>Status</th>
                    <th class="text-center">Kartu Stok</th>
                </tr>
            </thead>
            <tbody>
                <?php $totalVal = 0; ?>
                <?php if (empty($products)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data barang.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                    <?php
                        $val = (float) $p['stock_qty'] * (float) $p['avg_cost'];
                        $totalVal += $val;
                        $isLow = (float) $p['stock_qty'] <= (float) $p['min_stock'];
                    ?>
                    <tr>
                        <td><code><?= esc($p['code']) ?></code></td>
                        <td>
                            <div class="fw-medium"><?= esc($p['name']) ?></div>
                            <div class="text-muted"><?= esc($p['category_name']) ?></div>
                        </td>
                        <td><?= esc($p['unit_name']) ?></td>
                        <td class="text-end fw-semibold <?= $isLow ? 'text-danger' : '' ?>"><?= format_qty($p['stock_qty']) ?></td>
                        <td class="text-end"><?= format_qty($p['min_stock']) ?></td>
                        <?php if (has_role(['pemilik', 'admin'])): ?>
                        <td class="text-end"><?= format_rupiah($p['avg_cost']) ?></td>
                        <td class="text-end fw-semibold"><?= format_rupiah($val) ?></td>
                        <?php endif; ?>
                        <td>
                            <span class="badge <?= $isLow ? 'bg-danger' : 'bg-success' ?>">
                                <?= $isLow ? 'Stok Menipis' : 'Aman' ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <a href="<?= site_url('persediaan/kartu-stok/' . $p['id']) ?>" class="btn btn-sm btn-outline-primary py-0 px-2" title="Kartu Stok">
                                <i class="bi bi-card-list"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (has_role(['pemilik', 'admin']) && !empty($products)): ?>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-end">Total Nilai Persediaan</th>
                    <th class="text-end text-primary fs-6"><?= format_rupiah($totalVal) ?></th>
                    <th></th>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
