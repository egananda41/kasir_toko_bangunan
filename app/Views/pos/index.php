<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Top Operational Bar: Shift & Hold & Shortcuts -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 bg-white border rounded-3 px-3 py-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (!empty($activeShift)): ?>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                <i class="bi bi-circle-fill me-1" style="font-size:0.55rem;"></i>Shift Aktif: <?= esc($activeShift['shift_no']) ?>
            </span>
            <a href="<?= site_url('kasir/shift') ?>" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:0.78rem;">
                Tutup / Rincian Shift
            </a>
        <?php else: ?>
            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 px-2 py-1">
                <i class="bi bi-exclamation-triangle me-1"></i>Shift Belum Dibuka
            </span>
            <?php if (has_role('kasir')): ?>
            <button type="button" class="btn btn-sm btn-primary py-0 px-2" data-bs-toggle="modal" data-bs-target="#openShiftModal" style="font-size:0.78rem;">
                <i class="bi bi-door-open me-1"></i>Buka Shift
            </button>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="text-muted d-none d-md-inline" style="font-size:0.74rem;">
            <kbd>F2</kbd> Cari &bull; <kbd>Enter</kbd> Tambah &bull; <kbd>F4</kbd> Bayar
        </span>
    </div>
</div>

<div class="row g-3">
    <!-- Kolom Kiri: Pencarian + Filter Kategori + Grid Produk -->
    <div class="col-lg-8">
        <div class="mb-3">
            <div class="input-group bg-white rounded-3 border">
                <span class="input-group-text bg-transparent border-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="text" id="searchProduct" class="form-control border-0 shadow-none" placeholder="Scan barcode / ketik kode atau nama barang... (F2)" autofocus>
                <button type="button" class="btn btn-link text-muted text-decoration-none" id="clearSearchBtn" title="Bersihkan (Esc)"><i class="bi bi-x-lg"></i></button>
            </div>

            <!-- Filter Kategori Pill -->
            <div class="d-flex flex-wrap gap-2 mt-2" id="categoryFilterBar">
                <button type="button" class="pos-cat-pill active" data-cat="all">Semua produk</button>
                <?php foreach ($categories as $cat): ?>
                    <button type="button" class="pos-cat-pill" data-cat="<?= (int) $cat['id'] ?>"><?= esc($cat['name']) ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="row g-3" id="productGrid">
            <?php foreach ($products as $p): ?>
            <?php
                $habis = (float) $p['stock_qty'] <= 0;
                $low   = (float) $p['stock_qty'] <= (float) ($p['min_stock'] ?? 0);
            ?>
            <div class="col-sm-6 col-md-4 col-xl-3 pos-grid-item"
                 data-cat="<?= (int) $p['category_id'] ?>"
                 data-code="<?= esc(strtolower($p['code'])) ?>"
                 data-search="<?= esc(strtolower($p['code'] . ' ' . $p['name'])) ?>">
                <div class="pos-product-card">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-1 mb-2">
                            <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size:0.68rem;"><?= esc($p['category_name']) ?></span>
                            <div class="d-flex gap-1 align-items-center">
                                <?php if (!empty($p['tiers'])): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success" style="font-size:0.65rem;" title="Tersedia harga grosir">Grosir</span>
                                <?php endif; ?>
                                <span class="text-muted" style="font-size:0.68rem;"><?= esc($p['base_unit_name']) ?></span>
                            </div>
                        </div>
                        <div class="fw-semibold lh-sm mb-1" style="font-size:0.88rem;"><?= esc($p['name']) ?></div>
                        <div class="text-muted mb-3" style="font-size:0.74rem;"><?= esc($p['code']) ?></div>
                    </div>

                    <div class="d-flex justify-content-between align-items-end gap-2 pt-2 border-top">
                        <div>
                            <div class="fw-bold text-primary" style="font-size:0.92rem;"><?= format_rupiah($p['sell_price']) ?></div>
                            <div class="<?= $habis || $low ? 'text-danger fw-semibold' : 'text-muted' ?>" style="font-size:0.72rem;">
                                Stok: <?= $habis ? 'Habis' : format_qty($p['stock_qty']) ?>
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center btn-add-cart"
                                style="width:34px;height:34px;border-radius:8px;"
                                <?= $habis ? 'disabled' : '' ?>
                                data-product='<?= esc(json_encode($p), 'attr') ?>'
                                title="Tambah ke keranjang">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Kolom Kanan: Ringkasan Pembayaran -->
    <div class="col-lg-4">
        <form action="<?= site_url('pos/simpan') ?>" method="post" class="card card-clean sticky-top" style="top:84px;" id="posForm">
            <?= csrf_field() ?>
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <span class="fw-bold">Ringkasan Pembayaran</span>
                <span class="badge bg-primary rounded-pill" id="cartCount">0</span>
            </div>
            <div class="card-body d-flex flex-column gap-2">
                <!-- Pelanggan -->
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">Pelanggan</label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="btnGeneralCustomer" style="font-size:0.74rem;">
                            Pilih Umum
                        </button>
                    </div>
                    <select name="customer_id" id="posCustomer" class="form-select form-select-sm">
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>"
                                    data-code="<?= esc($c['code']) ?>"
                                    data-discount="<?= (float) ($c['discount_percent'] ?? 0) ?>"
                                    data-type="<?= esc($c['customer_type'] ?? 'umum') ?>">
                                <?= esc($c['name']) ?><?= (float) ($c['discount_percent'] ?? 0) > 0 ? ' (-' . (float) $c['discount_percent'] . '%)' : '' ?><?= (float) $c['credit_limit'] > 0 ? ' (Limit: ' . format_rupiah($c['credit_limit']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Item Dipilih -->
                <div class="small fw-semibold mt-1">Item Dipilih</div>
                <div class="border rounded-3 p-2 bg-light" style="min-height:140px;max-height:220px;overflow-y:auto;" id="cartContainer">
                    <div class="text-center text-muted small py-4">
                        <i class="bi bi-cart3 fs-3 d-block mb-1 opacity-50"></i>
                        Keranjang masih kosong
                    </div>
                </div>

                <!-- Subtotal & Diskon -->
                <div class="d-flex justify-content-between small pt-1">
                    <span class="text-muted">Sub total</span>
                    <strong id="posSubtotal">Rp 0</strong>
                </div>

                <div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">Diskon</label>
                        <span class="badge bg-info bg-opacity-10 text-info d-none" id="custDiscBadge" style="font-size:0.7rem;">Diskon Pelanggan</span>
                    </div>
                    <input type="hidden" name="discount_amount" id="posDiscountRaw" value="0">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light fw-semibold">Rp</span>
                        <input type="text" inputmode="numeric" id="posDiscountDisplay" class="form-control text-end fw-semibold" value="0">
                    </div>
                </div>

                <!-- Total Pembayaran -->
                <div class="py-2 border-top border-bottom">
                    <div class="text-muted small">Total pembayaran</div>
                    <div class="fs-4 fw-bold text-primary" id="posTotal">Rp 0</div>
                </div>

                <!-- Jenis & Saluran Pembayaran -->
                <div class="bg-light rounded-3 p-2 border">
                    <div class="small text-muted mb-1">Jenis transaksi:</div>
                    <input type="hidden" name="payment_type" id="posPayType" value="tunai">
                    <input type="hidden" name="payment_method" id="posPayMethod" value="tunai">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <button type="button" class="btn btn-sm btn-primary w-100 fw-semibold pay-type-btn active" data-type="tunai">
                                <i class="bi bi-cash me-1"></i>Lunas
                            </button>
                        </div>
                        <div class="col-6">
                            <button type="button" class="btn btn-sm btn-outline-primary w-100 fw-semibold pay-type-btn" data-type="kredit">
                                <i class="bi bi-calendar2-check me-1"></i>Kredit
                            </button>
                        </div>
                    </div>

                    <?php if (!empty($cashAccounts)): ?>
                    <div class="small text-muted mb-1">Saluran bayar:</div>
                    <select id="posChannelSelect" class="form-select form-select-sm">
                        <?php foreach ($cashAccounts as $acc): ?>
                            <option value="<?= (int) $acc['id'] ?>" data-label="<?= esc($acc['name']) ?>"><?= esc($acc['name']) ?></option>
                        <?php endforeach; ?>
                        <option value="split">Split Payment (Kombinasi 2 Metode)</option>
                    </select>
                    <?php endif; ?>
                </div>

                <div class="d-none" id="posDueWrap">
                    <label class="form-label small fw-semibold mb-1">Jatuh Tempo Piutang</label>
                    <input type="date" name="due_date" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+14 days')) ?>">
                </div>

                <!-- Pembayaran Single -->
                <div id="singlePaymentWrap">
                    <label class="form-label small fw-semibold mb-1" id="paidLabel">Uang Diterima (F4)</label>
                    <input type="hidden" name="paid_amount" id="posPaidRaw" value="0">
                    <input type="hidden" name="payments[0][cash_account_id]" id="singlePayAccId" value="<?= !empty($cashAccounts) ? (int) $cashAccounts[0]['id'] : '' ?>">
                    <input type="hidden" name="payments[0][method_label]" id="singlePayLabel" value="<?= !empty($cashAccounts) ? esc($cashAccounts[0]['name']) : 'Tunai' ?>">
                    <input type="hidden" name="payments[0][amount]" id="singlePayAmt" value="0">
                    <div class="input-group">
                        <span class="input-group-text bg-light fw-bold">Rp</span>
                        <input type="text" inputmode="numeric" id="posPaidDisplay" class="form-control text-end fw-bold fs-6" value="0">
                    </div>
                    <div class="d-flex flex-wrap gap-1 mt-1" id="quickCashBtns">
                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold" data-cash="exact">Uang Pas</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" data-cash="10000">+10.000</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" data-cash="20000">+20.000</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" data-cash="50000">+50.000</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" data-cash="100000">+100.000</button>
                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 ms-auto" data-cash="reset">0</button>
                    </div>
                </div>

                <!-- Split Payment -->
                <div id="splitPaymentWrap" class="d-none border rounded-3 p-2 bg-light">
                    <div class="small fw-semibold mb-2">Rincian Split Payment</div>
                    <?php if (count($cashAccounts) >= 2): ?>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <select id="splitAcc1" class="form-select form-select-sm" disabled>
                                <?php foreach ($cashAccounts as $i => $acc): ?>
                                    <option value="<?= (int) $acc['id'] ?>" data-label="<?= esc($acc['name']) ?>" <?= $i === 0 ? 'selected' : '' ?>><?= esc($acc['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <input type="text" inputmode="numeric" id="splitAmt1Disp" class="form-control form-control-sm text-end fw-semibold" value="0" placeholder="Nominal 1">
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <select id="splitAcc2" class="form-select form-select-sm" disabled>
                                <?php foreach ($cashAccounts as $i => $acc): ?>
                                    <option value="<?= (int) $acc['id'] ?>" data-label="<?= esc($acc['name']) ?>" <?= $i === 1 ? 'selected' : '' ?>><?= esc($acc['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <input type="text" inputmode="numeric" id="splitAmt2Disp" class="form-control form-control-sm text-end fw-semibold" value="0" placeholder="Nominal 2">
                        </div>
                    </div>
                    <div id="splitHiddenInputs"></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex justify-content-between align-items-center border rounded-3 px-2 py-2 bg-white">
                    <span class="small fw-semibold" id="posChangeLabel">Kembalian</span>
                    <span class="fs-6 fw-bold text-success" id="posChange">Rp 0</span>
                </div>

                <?php if (has_role('kasir')): ?>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" style="border-radius:10px;">
                    <i class="bi bi-check-circle me-1"></i>Bayar &amp; Sahkan
                </button>
                <?php else: ?>
                <div class="alert alert-info small mb-0 py-2">
                    <i class="bi bi-info-circle me-1"></i>Mode simulasi. Hanya <strong>Kasir</strong> yang dapat mengesahkan transaksi.
                </div>
                <?php endif; ?>

                <button type="button" class="btn btn-outline-secondary btn-sm w-100" id="clearCartBtn" style="border-radius:10px;">
                    <i class="bi bi-trash me-1"></i>Hapus keranjang
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Buka Shift Cepat -->
<div class="modal fade" id="openShiftModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form action="<?= site_url('kasir/shift/buka') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect_to" value="/pos">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Buka Shift Kasir</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Modal Awal Laci</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">Rp</span>
                        <input type="hidden" name="opening_cash" id="quickShiftCashRaw" value="0">
                        <input type="text" inputmode="numeric" class="form-control text-end js-rupiah-input" data-target="quickShiftCashRaw" data-step="10000" value="0" required>
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Catatan</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Opsional">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm w-100">Buka Shift</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const allProducts = <?= json_encode($products) ?>;
    const productMap = new Map(allProducts.map(p => [Number(p.id), p]));

    const cart = [];
    let activeCat = 'all';
    const searchInput = document.getElementById('searchProduct');
    const cartContainer = document.getElementById('cartContainer');
    const cartCount = document.getElementById('cartCount');

    const posDiscountRaw = document.getElementById('posDiscountRaw');
    const posDiscountDisplay = document.getElementById('posDiscountDisplay');
    const posPaidRaw = document.getElementById('posPaidRaw');
    const posPaidDisplay = document.getElementById('posPaidDisplay');
    const posPayType = document.getElementById('posPayType');
    const posPayMethod = document.getElementById('posPayMethod');
    const posCustomer = document.getElementById('posCustomer');
    const posDueWrap = document.getElementById('posDueWrap');
    const posChannelSelect = document.getElementById('posChannelSelect');
    const singlePaymentWrap = document.getElementById('singlePaymentWrap');
    const splitPaymentWrap = document.getElementById('splitPaymentWrap');
    const splitAcc1 = document.getElementById('splitAcc1');
    const splitAcc2 = document.getElementById('splitAcc2');
    const splitAmt1Disp = document.getElementById('splitAmt1Disp');
    const splitAmt2Disp = document.getElementById('splitAmt2Disp');
    const splitHiddenInputs = document.getElementById('splitHiddenInputs');
    const custDiscBadge = document.getElementById('custDiscBadge');

    let currentTotal = 0;
    let manualDiscountEdited = false;

    function formatRibuan(num) {
        return Math.max(0, Math.round(Number(num) || 0)).toLocaleString('id-ID');
    }
    function parseRibuan(str) {
        const d = String(str || '').replace(/\D/g, '');
        return d ? parseInt(d, 10) : 0;
    }
    function rupiah(n) {
        return 'Rp ' + formatRibuan(n);
    }

    function bindCurrencyInput(displayEl, rawEl, onChange) {
        displayEl.addEventListener('input', function () {
            const val = parseRibuan(this.value);
            rawEl.value = val;
            this.value = formatRibuan(val);
            onChange();
        });
        displayEl.addEventListener('focus', function () {
            if (parseRibuan(this.value) === 0) this.select();
        });
    }

    bindCurrencyInput(posDiscountDisplay, posDiscountRaw, () => {
        manualDiscountEdited = true;
        renderSummary();
    });
    bindCurrencyInput(posPaidDisplay, posPaidRaw, renderSummary);

    function getEffectiveUnitPrice(item) {
        const unit = item.units.find(u => Number(u.unit_id) === Number(item.unit_id)) || item.units[0];
        const factor = Number(unit.conversion_factor) || 1;
        const baseQty = item.qty * factor;
        const prod = productMap.get(Number(item.id));
        let price = Number(unit.sell_price) || 0;
        let isTier = false;
        if (prod && Array.isArray(prod.tiers) && prod.tiers.length > 0) {
            for (const t of prod.tiers) {
                if (baseQty >= Number(t.min_qty)) {
                    price = Math.round(Number(t.price) * factor);
                    isTier = true;
                }
            }
        }
        return { price, isTier };
    }

    function filterProducts() {
        const q = searchInput.value.toLowerCase().trim();
        document.querySelectorAll('.pos-grid-item').forEach(card => {
            const matchCat = activeCat === 'all' || card.dataset.cat === activeCat;
            const matchSearch = card.dataset.search.includes(q);
            card.style.display = (matchCat && matchSearch) ? '' : 'none';
        });
    }

    document.getElementById('categoryFilterBar').addEventListener('click', e => {
        const pill = e.target.closest('.pos-cat-pill');
        if (!pill) return;
        activeCat = pill.dataset.cat;
        document.querySelectorAll('.pos-cat-pill').forEach(p => p.classList.toggle('active', p === pill));
        filterProducts();
    });

    function addProductToCart(p) {
        const firstUnit = p.units[0];
        const existing = cart.find(i => i.id === p.id && i.unit_id === firstUnit.unit_id);
        if (existing) {
            existing.qty += 1;
        } else {
            cart.push({
                id: Number(p.id),
                name: p.name,
                units: p.units,
                unit_id: Number(firstUnit.unit_id),
                unit_name: firstUnit.unit_name,
                price: Number(firstUnit.sell_price),
                qty: 1
            });
        }
        renderCart();
    }

    // Keyboard shortcuts: F2 search, F4 bayar
    document.addEventListener('keydown', e => {
        if (e.key === 'F2') {
            e.preventDefault();
            searchInput.focus();
            searchInput.select();
        } else if (e.key === 'F4') {
            e.preventDefault();
            if (posChannelSelect && posChannelSelect.value === 'split' && splitAmt1Disp) {
                splitAmt1Disp.focus();
                splitAmt1Disp.select();
            } else {
                posPaidDisplay.focus();
                posPaidDisplay.select();
            }
        }
    });

    searchInput.addEventListener('input', filterProducts);
    searchInput.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            searchInput.value = '';
            filterProducts();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const q = searchInput.value.toLowerCase().trim();
            const cards = Array.from(document.querySelectorAll('.pos-grid-item'));
            const exact = cards.find(el => el.dataset.code === q && !el.querySelector('.btn-add-cart').disabled);
            const target = exact || cards.find(el => el.style.display !== 'none' && !el.querySelector('.btn-add-cart').disabled);
            if (target) {
                addProductToCart(JSON.parse(target.querySelector('.btn-add-cart').dataset.product));
                searchInput.select();
            }
        }
    });

    document.getElementById('clearSearchBtn').addEventListener('click', () => {
        searchInput.value = '';
        filterProducts();
        searchInput.focus();
    });

    document.querySelectorAll('.btn-add-cart').forEach(btn => {
        btn.addEventListener('click', () => addProductToCart(JSON.parse(btn.dataset.product)));
    });

    document.getElementById('clearCartBtn').addEventListener('click', () => {
        cart.length = 0;
        manualDiscountEdited = false;
        posPaidRaw.value = 0;
        posPaidDisplay.value = '0';
        posDiscountRaw.value = 0;
        posDiscountDisplay.value = '0';
        renderCart();
    });

    document.querySelectorAll('.pay-type-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const type = btn.dataset.type;
            posPayType.value = type;
            document.querySelectorAll('.pay-type-btn').forEach(b => {
                const isActive = b.dataset.type === type;
                b.classList.toggle('btn-primary', isActive);
                b.classList.toggle('btn-outline-primary', !isActive);
                b.classList.toggle('active', isActive);
            });
            const isCredit = type === 'kredit';
            posDueWrap.classList.toggle('d-none', !isCredit);
            document.getElementById('paidLabel').textContent = isCredit ? 'Uang Muka / DP (F4)' : 'Uang Diterima (F4)';

            if (isCredit) {
                const selectedOpt = posCustomer.selectedOptions[0];
                if (selectedOpt && selectedOpt.dataset.code === 'CUS-00') {
                    const creditOpt = Array.from(posCustomer.options).find(o => o.dataset.code !== 'CUS-00');
                    if (creditOpt) posCustomer.value = creditOpt.value;
                }
            }
            renderSummary();
        });
    });

    posCustomer.addEventListener('change', () => {
        manualDiscountEdited = false;
        renderSummary();
    });

    document.getElementById('btnGeneralCustomer').addEventListener('click', () => {
        const genOpt = Array.from(posCustomer.options).find(o => o.dataset.code === 'CUS-00');
        if (genOpt) {
            posCustomer.value = genOpt.value;
            manualDiscountEdited = false;
            renderSummary();
        }
    });

    if (posChannelSelect) {
        posChannelSelect.addEventListener('change', () => {
            const isSplit = posChannelSelect.value === 'split';
            singlePaymentWrap.classList.toggle('d-none', isSplit);
            splitPaymentWrap.classList.toggle('d-none', !isSplit);
            if (splitAcc1) splitAcc1.disabled = !isSplit;
            if (splitAcc2) splitAcc2.disabled = !isSplit;

            const singleAccId = document.getElementById('singlePayAccId');
            const singleLabel = document.getElementById('singlePayLabel');
            const singleAmt = document.getElementById('singlePayAmt');

            if (isSplit) {
                posPayMethod.value = 'split';
                if (singleAccId) singleAccId.disabled = true;
                if (singleLabel) singleLabel.disabled = true;
                if (singleAmt) singleAmt.disabled = true;
            } else {
                const opt = posChannelSelect.selectedOptions[0];
                posPayMethod.value = (opt?.dataset.label || 'tunai').toLowerCase();
                if (singleAccId) { singleAccId.disabled = false; singleAccId.value = posChannelSelect.value; }
                if (singleLabel) { singleLabel.disabled = false; singleLabel.value = opt?.dataset.label || 'Tunai'; }
                if (singleAmt) singleAmt.disabled = false;
            }
            renderSummary();
        });
    }

    if (splitAmt1Disp && splitAmt2Disp) {
        [splitAmt1Disp, splitAmt2Disp].forEach(el => {
            el.addEventListener('input', function () {
                this.value = formatRibuan(parseRibuan(this.value));
                renderSummary();
            });
        });
        [splitAcc1, splitAcc2].forEach(el => el.addEventListener('change', renderSummary));
    }

    document.getElementById('quickCashBtns').addEventListener('click', e => {
        const btn = e.target.closest('[data-cash]');
        if (!btn) return;
        const val = btn.dataset.cash;
        let next = 0;
        if (val === 'exact') next = currentTotal;
        else if (val === 'reset') next = 0;
        else next = (parseInt(posPaidRaw.value, 10) || 0) + parseInt(val, 10);
        posPaidRaw.value = next;
        posPaidDisplay.value = formatRibuan(next);
        renderSummary();
    });

    function renderCart() {
        cartCount.textContent = cart.length;
        if (cart.length === 0) {
            cartContainer.innerHTML = `
                <div class="text-center text-muted small py-4">
                    <i class="bi bi-cart3 fs-3 d-block mb-1 opacity-50"></i>
                    Keranjang masih kosong
                </div>`;
            renderSummary();
            return;
        }
        cartContainer.innerHTML = cart.map((item, idx) => {
            const eff = getEffectiveUnitPrice(item);
            item.price = eff.price;

            const unitControl = item.units.length > 1
                ? `<select name="items[${idx}][unit_id]" class="form-select form-select-sm cart-unit" data-idx="${idx}" style="max-width:130px;">
                        ${item.units.map(u => `<option value="${u.unit_id}" data-price="${u.sell_price}" data-name="${u.unit_name}" ${u.unit_id === item.unit_id ? 'selected' : ''}>${u.unit_name} (${rupiah(u.sell_price)})</option>`).join('')}
                   </select>`
                : `<input type="hidden" name="items[${idx}][unit_id]" value="${item.unit_id}">
                   <span class="badge bg-light text-dark border px-2 py-1">${item.unit_name} &bull; ${rupiah(item.price)}</span>`;

            return `
            <div class="bg-white border rounded-3 p-2 mb-2 small">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="fw-semibold">
                        ${item.name}
                        ${eff.isTier ? '<span class="badge bg-success bg-opacity-10 text-success ms-1" style="font-size:0.65rem;">Grosir</span>' : ''}
                    </div>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0 lh-1" data-remove="${idx}"><i class="bi bi-trash"></i></button>
                </div>
                <div class="d-flex align-items-center gap-1 mt-2 flex-wrap">
                    ${unitControl}
                    <input type="hidden" name="items[${idx}][product_id]" value="${item.id}">
                    <input type="hidden" name="items[${idx}][unit_price]" value="${item.price}">
                    <div class="input-group input-group-sm" style="max-width:105px;">
                        <button class="btn btn-outline-secondary px-2 btn-qty" type="button" data-idx="${idx}" data-delta="-1">−</button>
                        <input type="number" step="1" min="1" name="items[${idx}][qty]" class="form-control text-center px-1 cart-qty" data-idx="${idx}" value="${item.qty}">
                        <button class="btn btn-outline-secondary px-2 btn-qty" type="button" data-idx="${idx}" data-delta="1">+</button>
                    </div>
                    <div class="ms-auto fw-bold text-primary text-end">${rupiah(item.qty * item.price)}</div>
                </div>
            </div>`;
        }).join('');
        renderSummary();
    }

    cartContainer.addEventListener('click', e => {
        const rem = e.target.closest('[data-remove]');
        if (rem) {
            cart.splice(parseInt(rem.dataset.remove, 10), 1);
            renderCart();
            return;
        }
        const qbtn = e.target.closest('.btn-qty');
        if (qbtn) {
            const idx = parseInt(qbtn.dataset.idx, 10);
            const next = Math.round((cart[idx].qty + parseFloat(qbtn.dataset.delta)) * 10000) / 10000;
            if (next > 0) {
                cart[idx].qty = next;
                renderCart();
            }
        }
    });

    cartContainer.addEventListener('change', e => {
        if (e.target.classList.contains('cart-unit')) {
            const idx = parseInt(e.target.dataset.idx, 10);
            const opt = e.target.selectedOptions[0];
            cart[idx].unit_id = parseInt(e.target.value, 10);
            cart[idx].unit_name = opt.dataset.name;
            renderCart();
        }
    });

    cartContainer.addEventListener('input', e => {
        if (e.target.classList.contains('cart-qty')) {
            const idx = parseInt(e.target.dataset.idx, 10);
            cart[idx].qty = parseFloat(e.target.value) || 0;
            const eff = getEffectiveUnitPrice(cart[idx]);
            cart[idx].price = eff.price;
            renderSummary();
        }
    });

    function renderSummary() {
        const sub = cart.reduce((s, i) => s + (i.qty * i.price), 0);

        // Terapkan diskon pelanggan otomatis jika kasir belum mengedit diskon manual
        const custOpt = posCustomer.selectedOptions[0];
        const custDiscPct = custOpt ? (parseFloat(custOpt.dataset.discount) || 0) : 0;
        if (!manualDiscountEdited) {
            const autoDisc = Math.round(sub * (custDiscPct / 100));
            posDiscountRaw.value = autoDisc;
            posDiscountDisplay.value = formatRibuan(autoDisc);
            custDiscBadge.classList.toggle('d-none', custDiscPct <= 0);
            if (custDiscPct > 0) custDiscBadge.textContent = `Diskon Pelanggan ${custDiscPct}%`;
        } else {
            custDiscBadge.classList.add('d-none');
        }

        const disc = parseInt(posDiscountRaw.value, 10) || 0;
        currentTotal = Math.max(0, Math.round(sub) - disc);

        let paid = parseInt(posPaidRaw.value, 10) || 0;
        const isSplit = posChannelSelect && posChannelSelect.value === 'split';
        if (isSplit && splitAmt1Disp && splitAmt2Disp) {
            const a1 = parseRibuan(splitAmt1Disp.value);
            const a2 = parseRibuan(splitAmt2Disp.value);
            paid = a1 + a2;
            posPaidRaw.value = paid;
            const opt1 = splitAcc1.selectedOptions[0];
            const opt2 = splitAcc2.selectedOptions[0];
            splitHiddenInputs.innerHTML = `
                <input type="hidden" name="payments[0][cash_account_id]" value="${splitAcc1.value}">
                <input type="hidden" name="payments[0][method_label]" value="${opt1?.dataset.label || 'Tunai'}">
                <input type="hidden" name="payments[0][amount]" value="${a1}">
                <input type="hidden" name="payments[1][cash_account_id]" value="${splitAcc2.value}">
                <input type="hidden" name="payments[1][method_label]" value="${opt2?.dataset.label || 'Transfer'}">
                <input type="hidden" name="payments[1][amount]" value="${a2}">
            `;
        } else {
            const singleAmt = document.getElementById('singlePayAmt');
            if (singleAmt) singleAmt.value = paid;
        }

        document.getElementById('posSubtotal').textContent = rupiah(sub);
        document.getElementById('posTotal').textContent = rupiah(currentTotal);

        const changeEl = document.getElementById('posChange');
        if (posPayType.value === 'kredit') {
            document.getElementById('posChangeLabel').textContent = 'Sisa Piutang';
            changeEl.textContent = rupiah(Math.max(0, currentTotal - paid));
            changeEl.classList.remove('text-success');
            changeEl.classList.add('text-danger');
        } else {
            document.getElementById('posChangeLabel').textContent = 'Kembalian';
            changeEl.textContent = rupiah(Math.max(0, paid - currentTotal));
            changeEl.classList.remove('text-danger');
            changeEl.classList.add('text-success');
        }
    }
});
</script>
<?= $this->endSection() ?>
