<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="mb-3">
    <a href="<?= site_url('utang') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-clean mb-3">
            <div class="card-header bg-white fw-semibold py-3">Informasi Utang Pemasok</div>
            <div class="card-body row g-3 small">
                <div class="col-6"><span class="text-muted d-block">No. Pembelian</span><strong><?= esc($payable['purchase_no']) ?></strong></div>
                <div class="col-6"><span class="text-muted d-block">Pemasok</span><strong><?= esc($payable['supplier_name']) ?></strong></div>
                <div class="col-4"><span class="text-muted d-block">Total</span><strong><?= format_rupiah($payable['total_amount']) ?></strong></div>
                <div class="col-4"><span class="text-muted d-block">Terbayar</span><strong class="text-success"><?= format_rupiah($payable['paid_amount']) ?></strong></div>
                <div class="col-4"><span class="text-muted d-block">Sisa Utang</span><strong class="text-danger"><?= format_rupiah($payable['remaining_amount']) ?></strong></div>
            </div>
        </div>

        <div class="card card-clean">
            <div class="card-header bg-white fw-semibold py-3">Riwayat Pembayaran</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead><tr><th>No. Bayar</th><th>Tanggal</th><th>Metode</th><th class="text-end">Nominal</th><th>Petugas</th></tr></thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pembayaran.</td></tr>
                        <?php else: ?>
                            <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?= esc($p['payment_no']) ?></td>
                                <td><?= esc(date('d/m/Y', strtotime($p['payment_date']))) ?></td>
                                <td><?= ucfirst(esc($p['payment_method'])) ?></td>
                                <td class="text-end fw-semibold"><?= format_rupiah($p['amount']) ?></td>
                                <td><?= esc($p['user_name']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (has_role('admin') && in_array($payable['status'], ['unpaid', 'partial'], true)): ?>
    <div class="col-lg-5">
        <form action="<?= site_url('utang/' . $payable['id'] . '/bayar') ?>" method="post" class="card card-clean">
            <?= csrf_field() ?>
            <div class="card-header bg-white fw-semibold py-3">Bayar Utang Pemasok</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tanggal Bayar</label>
                    <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">
                        Nominal Bayar
                        <i class="bi bi-question-circle-fill text-muted ms-1" data-bs-toggle="tooltip"
                           title="Bisa dibayar sebagian (cicilan) atau penuh sesuai sisa utang ke pemasok."></i>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="hidden" name="amount" id="payDebtRaw" value="<?= (int) round((float) $payable['remaining_amount']) ?>">
                        <input type="text" inputmode="numeric" class="form-control text-end fw-semibold js-rupiah-input"
                               data-target="payDebtRaw" data-step="1000"
                               value="<?= (int) round((float) $payable['remaining_amount']) ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Metode Pembayaran</label>
                    <select name="payment_method" class="form-select">
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <input type="text" name="notes" class="form-control" placeholder="Opsional">
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Simpan Pembayaran</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
