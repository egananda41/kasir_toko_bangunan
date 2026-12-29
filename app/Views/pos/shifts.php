<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <?php if (!$activeShift): ?>
        <div class="card card-clean">
            <div class="card-header bg-white fw-semibold py-3">
                <i class="bi bi-door-open text-primary me-1"></i>Buka Shift Kasir
            </div>
            <form action="<?= site_url('kasir/shift/buka') ?>" method="post" class="card-body">
                <?= csrf_field() ?>
                <input type="hidden" name="redirect_to" value="/kasir/shift">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Modal Awal Laci Kasir</label>
                    <div class="input-group">
                        <span class="input-group-text">Rp</span>
                        <input type="hidden" name="opening_cash" id="openCashRaw" value="0">
                        <input type="text" inputmode="numeric" class="form-control text-end fw-semibold js-rupiah-input" data-target="openCashRaw" data-step="10000" value="0" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan (Opsional)</label>
                    <input type="text" name="notes" class="form-control" placeholder="Shift pagi / keterangan awal">
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-semibold">
                    <i class="bi bi-play-circle me-1"></i>Buka Shift Sekarang
                </button>
            </form>
        </div>
        <?php else: ?>
        <div class="card card-clean border-primary">
            <div class="card-header bg-primary text-white fw-semibold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cash-coin me-1"></i>Shift Aktif: <?= esc($activeShift['shift_no']) ?></span>
                <span class="badge bg-light text-primary">OPEN</span>
            </div>
            <div class="card-body">
                <div class="small text-muted mb-2">Dibuka: <strong><?= esc(date('d/m/Y H:i', strtotime($activeShift['opened_at']))) ?></strong></div>
                <table class="table table-sm table-bordered small mb-3">
                    <tr><td>Jumlah Transaksi</td><td class="text-end fw-semibold"><?= (int) $activeSummary['tx_count'] ?></td></tr>
                    <tr><td>Total Penjualan</td><td class="text-end fw-semibold"><?= format_rupiah($activeSummary['total_sales']) ?></td></tr>
                    <tr><td>Modal Awal Laci</td><td class="text-end"><?= format_rupiah($activeShift['opening_cash']) ?></td></tr>
                    <tr><td>Penjualan Tunai (Masuk Laci)</td><td class="text-end text-success fw-semibold"><?= format_rupiah($activeSummary['cash_in_drawer']) ?></td></tr>
                    <tr><td>Non-Tunai (Transfer / QRIS)</td><td class="text-end"><?= format_rupiah($activeSummary['non_cash_sales']) ?></td></tr>
                    <tr><td>Penjualan Kredit</td><td class="text-end"><?= format_rupiah($activeSummary['credit_sales']) ?></td></tr>
                    <tr class="table-primary"><th>Kas Seharusnya di Laci</th><th class="text-end"><?= format_rupiah($activeSummary['expected_cash']) ?></th></tr>
                </table>

                <form action="<?= site_url('kasir/shift/' . $activeShift['id'] . '/tutup') ?>" method="post" onsubmit="return confirm('Tutup shift kasir ini sekarang?')">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Uang Fisik Aktual di Laci</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="hidden" name="actual_cash" id="actualCashRaw" value="<?= (int) round((float) $activeSummary['expected_cash']) ?>">
                            <input type="text" inputmode="numeric" class="form-control text-end fw-bold js-rupiah-input" data-target="actualCashRaw" data-step="1000" value="<?= (int) round((float) $activeSummary['expected_cash']) ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Tutup Shift</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Penjelasan jika ada selisih kas">
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= site_url('pos') ?>" class="btn btn-outline-primary flex-fill">Ke Kasir</a>
                        <button type="submit" class="btn btn-danger flex-fill fw-semibold"><i class="bi bi-lock me-1"></i>Tutup Shift</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-7">
        <div class="card card-clean">
            <div class="card-header bg-white fw-semibold py-3">Riwayat Shift Kasir</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>No. Shift</th>
                            <th>Kasir</th>
                            <th>Waktu Buka</th>
                            <th class="text-end">Modal</th>
                            <th class="text-end">Kas Sistem</th>
                            <th class="text-end">Aktual</th>
                            <th class="text-end">Selisih</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($shifts)): ?>
                            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada riwayat shift kasir.</td></tr>
                        <?php else: ?>
                            <?php foreach ($shifts as $s): ?>
                            <tr>
                                <td class="fw-medium"><?= esc($s['shift_no']) ?></td>
                                <td><?= esc($s['cashier_name']) ?></td>
                                <td><?= esc(date('d/m H:i', strtotime($s['opened_at']))) ?></td>
                                <td class="text-end"><?= format_rupiah($s['opening_cash']) ?></td>
                                <td class="text-end"><?= format_rupiah($s['expected_cash']) ?></td>
                                <td class="text-end"><?= $s['actual_cash'] !== null ? format_rupiah($s['actual_cash']) : '-' ?></td>
                                <td class="text-end fw-semibold <?= (float) $s['diff_amount'] < 0 ? 'text-danger' : ((float) $s['diff_amount'] > 0 ? 'text-success' : '') ?>">
                                    <?= $s['status'] === 'closed' ? format_rupiah($s['diff_amount']) : '-' ?>
                                </td>
                                <td>
                                    <span class="badge <?= $s['status'] === 'open' ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $s['status'] === 'open' ? 'Aktif' : 'Ditutup' ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
