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
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Cari</button>
    </form>

    <?php if (has_role('admin')): ?>
    <a href="<?= site_url('master/produk/tambah') ?>" class="btn btn-sm btn-success">
        <i class="bi bi-plus-lg me-1"></i>Tambah Barang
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
                    <th>Kategori</th>
                    <th>Satuan Dasar</th>
                    <th>Konversi Satuan</th>
                    <th class="text-end">Harga Jual</th>
                    <?php if (has_role(['pemilik', 'admin'])): ?>
                    <th class="text-end">Biaya Rata-rata</th>
                    <?php endif; ?>
                    <th class="text-end">Stok</th>
                    <th class="text-end">Min</th>
                    <th>Status</th>
                    <?php if (has_role('admin')): ?>
                    <th class="text-center">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr><td colspan="11" class="text-center text-muted py-4">Belum ada data barang.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                    <tr>
                        <td><code><?= esc($p['code']) ?></code></td>
                        <td class="fw-medium"><?= esc($p['name']) ?></td>
                        <td><?= esc($p['category_name']) ?></td>
                        <td><?= esc($p['base_unit_name']) ?></td>
                        <td>
                            <?php if (!empty($conversions[$p['id']])): ?>
                                <?php foreach ($conversions[$p['id']] as $c): ?>
                                    <div class="text-muted">1 <?= esc($c['unit_name']) ?> = <?= format_qty($c['conversion_factor']) ?> <?= esc($p['base_unit_name']) ?>
                                        <?= $c['sell_price'] !== null ? '(' . format_rupiah($c['sell_price']) . ')' : '' ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><?= format_rupiah($p['sell_price']) ?></td>
                        <?php if (has_role(['pemilik', 'admin'])): ?>
                        <td class="text-end"><?= format_rupiah($p['avg_cost']) ?></td>
                        <?php endif; ?>
                        <td class="text-end fw-semibold <?= (float) $p['stock_qty'] <= (float) $p['min_stock'] ? 'text-danger' : '' ?>">
                            <?= format_qty($p['stock_qty']) ?>
                        </td>
                        <td class="text-end"><?= format_qty($p['min_stock']) ?></td>
                        <td>
                            <span class="badge <?= (int) $p['is_active'] === 1 ? 'bg-success' : 'bg-secondary' ?>">
                                <?= (int) $p['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <?php if (has_role('admin')): ?>
                        <td class="text-center">
                            <a href="<?= site_url('master/produk/edit/' . $p['id']) ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i>
                            </a>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
