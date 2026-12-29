<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<form method="get" class="d-flex flex-wrap gap-2 mb-3 filter-form">
    <select name="status" class="form-select form-select-sm" style="width:170px;">
        <option value="">Semua Status</option>
        <option value="unpaid" <?= $status === 'unpaid' ? 'selected' : '' ?>>Belum Lunas</option>
        <option value="partial" <?= $status === 'partial' ? 'selected' : '' ?>>Cicilan / Sebagian</option>
        <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Lunas</option>
    </select>
    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
</form>

<div class="card card-clean">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>No. Nota</th>
                    <th>Pelanggan</th>
                    <th class="text-end">Total Tagihan</th>
                    <th class="text-end">Terbayar</th>
                    <th class="text-end">Sisa</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($receivables)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data piutang pelanggan.</td></tr>
                <?php else: ?>
                    <?php foreach ($receivables as $r): ?>
                    <?php $badge = match($r['status']) { 'paid' => 'bg-success', 'partial' => 'bg-info text-dark', 'void' => 'bg-secondary', default => 'bg-warning text-dark' }; ?>
                    <tr>
                        <td class="fw-medium"><?= esc($r['invoice_no']) ?></td>
                        <td><?= esc($r['customer_name']) ?></td>
                        <td class="text-end"><?= format_rupiah($r['total_amount']) ?></td>
                        <td class="text-end text-success"><?= format_rupiah($r['paid_amount']) ?></td>
                        <td class="text-end fw-semibold text-danger"><?= format_rupiah($r['remaining_amount']) ?></td>
                        <td><?= $r['due_date'] ? esc(date('d/m/Y', strtotime($r['due_date']))) : '-' ?></td>
                        <td><span class="badge <?= $badge ?>"><?= ucfirst(esc($r['status'])) ?></span></td>
                        <td class="text-center text-nowrap">
                            <a href="<?= site_url('piutang/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary" title="Detail / Bayar"><i class="bi bi-eye"></i></a>
                            <?php
                                $rawPhone = preg_replace('/\D+/', '', (string) ($r['customer_phone'] ?? ''));
                                if (str_starts_with($rawPhone, '0')) {
                                    $rawPhone = '62' . substr($rawPhone, 1);
                                }
                                $isOpen = in_array($r['status'], ['unpaid', 'partial'], true);
                            ?>
                            <?php if ($isOpen && strlen($rawPhone) >= 9): ?>
                                <?php
                                    $dueTxt = $r['due_date'] ? date('d/m/Y', strtotime($r['due_date'])) : '-';
                                    $waMsg  = "Halo {$r['customer_name']}, pengingat tagihan Nota {$r['invoice_no']} sebesar " . format_rupiah($r['remaining_amount']) . " (jatuh tempo {$dueTxt}). Terima kasih - UD Sumber Rejeki.";
                                ?>
                                <a href="https://wa.me/<?= esc($rawPhone) ?>?text=<?= rawurlencode($waMsg) ?>" target="_blank" class="btn btn-sm btn-outline-success" title="Kirim Pengingat WhatsApp">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
