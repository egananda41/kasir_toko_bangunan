# PROMPT IMPLEMENTASI SELURUH PROSES BISNIS TERINTEGRASI — UD SUMBER REJEKI (CODEIGNITER 4.7)

> **Instruksi untuk Model AI Pelaksana:**
> Fondasi proyek (12 file migrasi, `InitialSeeder`, Router, Auth/RBAC/CSRF, Layout, dan seluruh View & Controller dasar) **SUDAH ADA** di workspace `d:\Coding\CI4\kasir-app`.
> Tugas Anda sekarang adalah mengimplementasikan **SELURUH PROSES BISNIS TERINTEGRASI** secara lengkap, atomik, dan akurat sesuai aturan akuntansi perpetual *Moving Average* serta spesifikasi pengujian UD Sumber Rejeki.
> Kerjakan **secara berurutan dari Tahap 1 sampai Tahap 7**.
> **DILARANG** menyingkat kode (`// ...`, `// TODO`), **DILARANG** mengubah skema tabel/migrasi yang sudah ada kecuali benar-benar diperlukan, dan **WAJIB** menjalankan seluruh verifikasi di Tahap 7 sampai lulus 100% tanpa error.

---

## 0. KONTEKS CODEBASE & ATURAN WAJIB

### 0.1 Kondisi Proyek Saat Ini
- **Workspace:** `d:\Coding\CI4\kasir-app` (CodeIgniter 4.7.7, PHP 8.3, MySQLi `kasir_sumber_rejeki`).
- **OS & Shell:** Windows PowerShell 5.1 (jangan gunakan `&&`; gunakan `;`).
- **Sudah berfungsi penuh:** Auth (`AuthController`), Filters (`auth`, `guest`, `role`, `csrf`), `AuditLogModel::record(...)`, CRUD Master Data (`Master\*Controller`), CRUD Pengguna (`UserController`), serta semua View dasar F01–F09.
- **Masih placeholder (HARUS ANDA IMPLEMENTASIKAN PENUH):**
  1. `PurchaseController::store`, `PurchaseController::approve`
  2. `PosController::store`
  3. `StockOpnameController::store`, `StockOpnameController::approve`
  4. `ReturnController::store`, `ReturnController::process`, `ReturnController::approve` (+ pemilih item transaksi asal di `returns/create.php`)
  5. `ReceivableController::pay`
  6. `PayableController::pay`
  7. `Finance\CashController::store`
  8. `Finance\ExpenseController::store`
  9. `Finance\PeriodController::close`

### 0.2 Aturan Ketat Proses Bisnis (WAJIB DIPATUHI)
1. **Atomisitas Transaksi Basis Data (Skenario T09):**
   - Setiap proses bisnis yang mengubah lebih dari satu tabel WAJIB dibungkus `$db->transException(true)->transStart()` ... `$db->transComplete()` (atau `transBegin()` / `transCommit()` / `transRollback()` dalam `try/catch`).
   - Jika terjadi kegagalan validasi atau error DB pada detail item, stok, piutang/utang, atau kas, **SELURUH perubahan harus di-rollback** (tidak boleh ada data parsial).
2. **Konkursi / Row Locking Stok:**
   - Saat membaca `products` di dalam transaksi untuk mengubah `stock_qty` atau `avg_cost`, gunakan `SELECT ... FROM products WHERE id = ? FOR UPDATE` agar tidak terjadi race condition.
3. **Pencegahan Stok Negatif (Skenario T04):**
   - Sistem WAJIB menolak transaksi (penjualan, retur pembelian, atau penyesuaian keluar) apabila `stock_qty < base_qty` yang diminta. Lempar `\RuntimeException` agar transaksi rollback total.
4. **Konversi Satuan Transaksi ke Satuan Dasar (Skenario T11):**
   - Semua stok (`products.stock_qty`) dan biaya rata-rata (`products.avg_cost`) disimpan dalam **satuan dasar** (`products.base_unit_id`).
   - Jika `unit_id === product.base_unit_id`, maka `conversion_factor = 1.0000`.
   - Jika `unit_id !== product.base_unit_id`, ambil `conversion_factor` dari tabel `product_unit_conversions` berdasarkan `(product_id, unit_id)`. Jika tidak ditemukan, **tolak transaksi**.
   - Rumus: `base_qty = qty * conversion_factor`.
5. **Rumus Moving Average & HPP (Halaman 7 Proposal):**
   - Pertahankan `avg_cost` dengan presisi **4 angka desimal** (`round(..., 4)`). Pembulatan rupiah pada nilai total/subtotal/HPP transaksi dilakukan konsisten ke **2 angka desimal** (`round(..., 2)`).
   - **Saat Pembelian Masuk:**
     - `base_unit_cost = (subtotal_item_bersih) / base_qty` *(di mana `subtotal_item_bersih = (qty * unit_cost) - item_discount`)*.
     - `old_value = old_stock_qty * old_avg_cost`
     - `new_stock_qty = old_stock_qty + base_qty`
     - `new_avg_cost = ($new_stock_qty > 0) ? round(($old_value + $subtotal_item_bersih) / $new_stock_qty, 4) : round($base_unit_cost, 4)`
   - **Saat Penjualan Disahkan:**
     - `historical_avg_cost = product.avg_cost` *(biaya rata-rata saat penjualan disahkan)*
     - `cogs_total = round(base_qty * historical_avg_cost, 2)`
     - `new_stock_qty = old_stock_qty - base_qty` *(nilai `avg_cost` TIDAK berubah saat penjualan)*.
6. **Aturan Kunci Periode Akuntansi:**
   - Sebelum menyimpan transaksi (pembelian, penjualan/POS, opname, retur, pelunasan, kas manual, biaya), cek tabel `accounting_periods` untuk tanggal transaksi tersebut.
   - Jika terdapat periode dengan `status = 'closed'` yang mencakup tanggal transaksi (`start_date <= txDate AND end_date >= txDate`), **TOLAK transaksi** dengan pesan `'Periode akuntansi untuk tanggal tersebut sudah ditutup.'`.
7. **Koreksi Tanpa Menghapus Riwayat & Audit Log:**
   - JANGAN pernah menghapus (`DELETE`) data transaksi yang sudah sah. Gunakan status/transaksi pembalik (retur/adjustment).
   - Catat setiap aksi bisnis penting ke `AuditLogModel::record(...)`.
8. **Pemisahan Akuntansi Keuangan:**
   - Pelunasan piutang/utang (`payments`) **hanya** mengubah saldo tagihan dan kas (`cash_entries`), **BUKAN** pendapatan/beban baru.
   - Setoran modal (`capital`) dan prive (`prive`) **hanya** tercatat di `cash_entries`, **TIDAK** masuk ke Laporan Laba Rugi.

---

## TAHAP 1: BANGUN SERVICE LAYER INTI (`app/Services/`)

Buat folder `app/Services/` dan buat 3 service fondasi berikut terlebih dahulu agar semua modul transaksi rapi dan bebas duplikasi kode:

### 1.1 `app/Services/NumberGeneratorService.php`
Method static atau instance `generate(string $table, string $column, string $prefix, ?string $date = null): string`:
- Format nomor unik: `{PREFIX}-{YYYYMMDD}-{001}` (3 digit urut per tanggal, contoh: `INV-20261222-001`, `PO-20261222-001`, `OPN-20261222-001`, `RTR-20261222-001`, `PAY-20261222-001`, `KAS-20261222-001`, `EXP-20261222-001`).
- Cari nomor terakhir pada `$table` yang diawali `{PREFIX}-{YYYYMMDD}-` (urut `DESC LIMIT 1`), ambil 3 digit belakang, tambah 1, lalu `str_pad(..., 3, '0', STR_PAD_LEFT)`.

### 1.2 `app/Services/PeriodService.php`
- `assertDateOpen(string $date): void`:
  - Cek tabel `accounting_periods` di mana `status = 'closed'`, `start_date <= $date`, dan `end_date >= $date`.
  - Jika ditemukan, lempar `\RuntimeException("Transaksi ditolak: periode akuntansi untuk tanggal {$date} sudah ditutup.")`.
- `closePeriod(int $periodId, int $userId): void`:
  - Validasi periode ada dan statusnya masih `'open'`.
  - Update `status = 'closed'`, `closed_by = $userId`, `closed_at = date('Y-m-d H:i:s')`, `updated_at = now`.
  - Catat ke `AuditLogModel::record('finance', 'period_closed', ...)`.

### 1.3 `app/Services/InventoryService.php`
Semua mutasi stok **WAJIB** melewati service ini (dipanggil di dalam DB transaction pemanggil):
- `resolveConversion(int $productId, int $unitId): array` -> mengembalikan `['product' => $productRow, 'conversion_factor' => float, 'sell_price' => float]`.
  - Kunci baris `products` dengan `FOR UPDATE`.
  - Jika `$unitId === (int)$product['base_unit_id']`, `conversion_factor = 1.0`.
  - Jika beda, cari di `product_unit_conversions`; jika tidak ada lempar `\RuntimeException('Satuan tidak terdaftar untuk barang tersebut.')`.
- `stockIn(int $productId, float $baseQty, float $totalCostValue, string $movementType, string $refTable, int $refId, string $refNo, string $movementDate, ?int $userId = null, ?string $notes = null, bool $recalcAvg = true): array`:
  - Kunci baris `products` dengan `FOR UPDATE`.
  - Validasi `$baseQty > 0`.
  - Hitung `$oldQty = (float)$p['stock_qty']`, `$oldAvg = (float)$p['avg_cost']`, `$oldVal = $oldQty * $oldAvg`.
  - `$newQty = round($oldQty + $baseQty, 4)`.
  - Jika `$recalcAvg === true`:
    - `$newAvg = ($newQty > 0) ? round(($oldVal + $totalCostValue) / $newQty, 4) : 0.0;`
  - Jika `$recalcAvg === false` (mis. saat penyesuaian opname masuk pada biaya rata-rata existing):
    - `$newAvg = $oldAvg;`
  - `$unitCost = ($baseQty > 0) ? round($totalCostValue / $baseQty, 4) : $newAvg;`
  - `$balanceValue = round($newQty * $newAvg, 2);`
  - Update `products`: `stock_qty = $newQty`, `avg_cost = $newAvg`, `updated_at = now`.
  - Insert ke `stock_movements` (`direction = 'in'`, `qty_change = $baseQty`, `unit_cost = $unitCost`, `value_change = round($totalCostValue, 2)`, `balance_qty = $newQty`, `balance_avg_cost = $newAvg`, `balance_value = $balanceValue`, dll.).
  - Kembalikan `['new_qty' => $newQty, 'new_avg_cost' => $newAvg, 'unit_cost' => $unitCost]`.
- `stockOut(int $productId, float $baseQty, string $movementType, string $refTable, int $refId, string $refNo, string $movementDate, ?int $userId = null, ?string $notes = null, ?float $overrideUnitCost = null): array`:
  - Kunci baris `products` dengan `FOR UPDATE`.
  - Validasi `$baseQty > 0`.
  - Validasi **cegah stok negatif**: jika `(float)$p['stock_qty'] + 0.00001 < $baseQty`, lempar `\RuntimeException("Stok tidak mencukupi untuk barang {$p['code']} - {$p['name']} (tersedia: {$p['stock_qty']}, diminta: {$baseQty}).")`.
  - `$oldQty = (float)$p['stock_qty']`, `$oldAvg = (float)$p['avg_cost']`.
  - `$unitCost = $overrideUnitCost !== null ? round($overrideUnitCost, 4) : $oldAvg;`
  - `$valueOut = round($baseQty * $unitCost, 2);`
  - `$newQty = round($oldQty - $baseQty, 4);`
  - Jika `$overrideUnitCost !== null` (mis. retur pembelian dengan biaya perolehan asal berbeda dari avg_cost saat ini):
    - Hitung ulang `avg_cost` sisa persediaan: `$remainingVal = max(0, ($oldQty * $oldAvg) - $valueOut);`
    - `$newAvg = ($newQty > 0) ? round($remainingVal / $newQty, 4) : 0.0;`
  - Selain itu (penjualan / opname keluar):
    - `$newAvg = $oldAvg;`
  - `$balanceValue = round($newQty * $newAvg, 2);`
  - Update `products`: `stock_qty = $newQty`, `avg_cost = $newAvg`, `updated_at = now`.
  - Insert ke `stock_movements` (`direction = 'out'`, `qty_change = $baseQty`, `unit_cost = $unitCost`, `value_change = $valueOut`, `balance_qty = $newQty`, `balance_avg_cost = $newAvg`, `balance_value = $balanceValue`, dll.).
  - Kembalikan `['unit_cost' => $unitCost, 'cogs_total' => $valueOut, 'new_qty' => $newQty, 'new_avg_cost' => $newAvg]`.

---

## TAHAP 2: PROSES BISNIS PEMBELIAN (`PurchaseService` & `PurchaseController`)

### 2.1 `app/Services/PurchaseService.php`
Implementasikan method `createPurchase(array $payload, int $userId): int`:
1. Validasi: `supplier_id` valid, `purchase_date` valid & `PeriodService::assertDateOpen($purchaseDate)`, minimal 1 item dengan `qty > 0` dan `unit_cost >= 0`.
2. Mulai transaksi DB (`transBegin()`).
3. Generate `purchase_no` unik lewat `NumberGeneratorService::generate('purchases', 'purchase_no', 'PO', $purchaseDate)` jika kosong atau pakai yang dikirim (validasi unik).
4. Hitung setiap item:
   - Panggil `InventoryService::resolveConversion($productId, $unitId)` -> dapatkan `conversion_factor`.
   - `base_qty = round($qty * $conversion_factor, 4)`.
   - `item_subtotal = round(($qty * $unit_cost) - $item_discount, 2)`.
   - `base_unit_cost = round($item_subtotal / $base_qty, 4)`.
5. Hitung header:
   - `subtotal = sum(item_subtotal)`.
   - `discount_amount = min($subtotal, max(0, (float)($payload['discount_amount'] ?? 0)))`.
   - `total_amount = round($subtotal - $discount_amount, 2)`.
   - Jika `payment_type === 'tunai'`: `paid_amount = $total_amount`, `due_date = null`.
   - Jika `payment_type === 'kredit'`: `paid_amount = min($total_amount, max(0, (float)($payload['paid_amount'] ?? 0)))` (default 0).
6. Insert header ke `purchases` (`status = 'posted'`).
7. Untuk setiap item:
   - Alokasikan porsi diskon header secara proporsional ke biaya perolehan persediaan bila `discount_amount > 0`:
     - `effective_cost_total = ($subtotal > 0) ? round($item_subtotal - ($item_subtotal / $subtotal * $discount_amount), 2) : $item_subtotal`.
     - `effective_base_unit_cost = round($effective_cost_total / $base_qty, 4)`.
   - Insert ke `purchase_items`.
   - Panggil `InventoryService::stockIn($productId, $base_qty, $effective_cost_total, 'purchase', 'purchases', $purchaseId, $purchaseNo, $purchaseDate . ' ' . date('H:i:s'), $userId, "Pembelian {$purchaseNo}", true)`.
8. Dampak Keuangan:
   - Jika `paid_amount > 0`: insert ke `cash_entries` (`entry_type = 'out'`, `category = 'purchase'`, `amount = $paid_amount`, `reference_table = 'purchases'`, `reference_id = $purchaseId`).
   - Jika `payment_type === 'kredit'` dan `$remaining = round($total_amount - $paid_amount, 2) > 0`:
     - Insert ke `payables` (`purchase_id`, `supplier_id`, `total_amount`, `paid_amount`, `remaining_amount = $remaining`, `due_date`, `status = ($paid_amount > 0 ? 'partial' : 'unpaid')`).
9. Commit transaksi, catat `AuditLogModel::record('purchases', 'purchase_created', ...)`, kembalikan `$purchaseId`.

Implementasikan juga `approvePurchase(int $purchaseId, int $approverId): void`:
- Update `purchases.approved_by = $approverId`, `updated_at = now`. Catat `AuditLogModel`.

### 2.2 Update `PurchaseController` & `app/Views/purchases/create.php`
- Hubungkan `PurchaseController::store()` ke `PurchaseService::createPurchase(...)` dengan error handling flash message yang jelas. Setelah sukses, redirect ke `/pembelian/{id}`.
- Hubungkan `PurchaseController::approve($id)` ke `PurchaseService::approvePurchase(...)`.
- Pada `PurchaseController::create()` dan `app/Views/purchases/create.php`:
  - Kirim daftar satuan yang valid per produk (satuan dasar + `product_unit_conversions`) sebagai JSON data attribute pada `<option>` produk, sehingga saat Admin memilih barang di form pembelian, dropdown satuan pada baris tersebut **otomatis hanya menampilkan satuan yang valid untuk barang itu** (mencegah kesalahan pilih satuan tanpa konversi).

---

## TAHAP 3: PROSES BISNIS PENJUALAN / POS (`SaleService` & `PosController`)

### 3.1 `app/Services/SaleService.php`
Implementasikan `createSale(array $payload, int $userId): int`:
1. Validasi: `sale_date` (default `date('Y-m-d H:i:s')`), panggil `PeriodService::assertDateOpen(substr($saleDate, 0, 10))`, minimal 1 item dengan `qty > 0`.
2. Validasi jenis bayar:
   - Jika `payment_type === 'kredit'`:
     - `customer_id` WAJIB diisi dan bukan Pelanggan Umum tanpa identitas (atau cek `customers.credit_limit`: jika `credit_limit > 0`, pastikan `total_piutang_berjalan_pelanggan + sisa_kredit_baru <= credit_limit`; jika melampaui, tolak dengan pesan informatif).
3. Mulai transaksi DB (`transBegin()`).
4. Generate `invoice_no` unik lewat `NumberGeneratorService::generate('sales', 'invoice_no', 'INV', substr($saleDate, 0, 10))`.
5. Proses awal item & subtotal:
   - Untuk setiap item:
     - Panggil `InventoryService::resolveConversion($productId, $unitId)` -> dapatkan `conversion_factor`, `sell_price` (jika satuan konversi punya `sell_price` khusus pakai itu, jika tidak pakai `product.sell_price * conversion_factor`).
     - `base_qty = round($qty * $conversion_factor, 4)`.
     - `unit_price = isset($item['unit_price']) && $item['unit_price'] !== '' ? (float)$item['unit_price'] : $resolvedPrice`.
     - `item_discount = max(0, (float)($item['discount_amount'] ?? 0))`.
     - `item_subtotal = round(($qty * $unit_price) - $item_discount, 2)`.
6. Hitung total header:
   - `subtotal = sum(item_subtotal)`.
   - `discount_amount = min($subtotal, max(0, (float)($payload['discount_amount'] ?? 0)))`.
   - `total_amount = round($subtotal - $discount_amount, 2)`.
   - `paid_amount = max(0, (float)($payload['paid_amount'] ?? 0))`.
   - Jika `payment_type === 'tunai'`:
     - Jika `$paid_amount < $total_amount`, lempar `\RuntimeException('Nominal pembayaran tunai kurang dari total belanja.')`.
     - `change_amount = round($paid_amount - $total_amount, 2)`.
     - `cash_received = $total_amount`.
   - Jika `payment_type === 'kredit'`:
     - `change_amount = 0.00`.
     - `cash_received = min($paid_amount, $total_amount)`.
     - `receivable_remaining = round($total_amount - $cash_received, 2)`.
7. Insert header sementara ke `sales` (`total_cogs = 0`, `status = 'posted'`).
8. Loop setiap item:
   - Panggil `InventoryService::stockOut($productId, $base_qty, 'sale', 'sales', $saleId, $invoiceNo, $saleDate, $userId, "Penjualan {$invoiceNo}")`.
     - *(Otomatis menolak jika stok kurang — Skenario T04 — dan me-rollback seluruh transaksi!)*
   - Simpan ke `sale_items` dengan `historical_avg_cost = $out['unit_cost']` dan `cogs_total = $out['cogs_total']`.
   - Akumulasi `$totalCogs += $out['cogs_total']`.
9. Update `sales.total_cogs = round($totalCogs, 2)`.
10. Dampak Keuangan:
    - Jika `$cash_received > 0`: insert ke `cash_entries` (`entry_type = 'in'`, `category = 'sale'`, `amount = $cash_received`, `reference_table = 'sales'`, `reference_id = $saleId`).
    - Jika `payment_type === 'kredit'` dan `$receivable_remaining > 0`:
      - Insert ke `receivables` (`sale_id`, `customer_id`, `total_amount`, `paid_amount = $cash_received`, `remaining_amount = $receivable_remaining`, `due_date`, `status = ($cash_received > 0 ? 'partial' : 'unpaid')`).
11. Commit transaksi, catat `AuditLogModel::record('sales', 'sale_created', ...)`, kembalikan `$saleId`.

### 3.2 Update `PosController::store()`
- Panggil `SaleService::createSale(...)` di dalam `try/catch`.
- Jika gagal, redirect back dengan flash `error`.
- Jika sukses, redirect ke `/penjualan/{saleId}/nota` (atau `/penjualan/{saleId}`) dengan flash `success` `'Transaksi berhasil disahkan.'`.

---

## TAHAP 4: PROSES BISNIS STOK OPNAME (`StockOpnameService` & `StockOpnameController`)

### 4.1 `app/Services/StockOpnameService.php`
1. `createOpname(array $payload, int $userId): int`:
   - Cek `PeriodService::assertDateOpen($opnameDate)`.
   - Mulai transaksi DB.
   - Generate `opname_no` (`OPN-YYYYMMDD-XXX`) jika kosong.
   - Insert header `stock_opnames` (`status = 'pending'`, `created_by = $userId`).
   - Untuk setiap item produk: ambil `system_qty = products.stock_qty` dan `unit_cost = products.avg_cost`, hitung `diff_qty = round($physicalQty - $systemQty, 4)`, `diff_value = round($diffQty * $unitCost, 2)`. Simpan item (minimal yang ada perubahan atau seluruh item) ke `stock_opname_items`.
   - Commit & catat `AuditLogModel`.
2. `approveOpname(int $opnameId, int $approverId): void`:
   - Mulai transaksi DB.
   - Ambil `stock_opnames` (`status` harus `'pending'`), cek `PeriodService::assertDateOpen($opname['opname_date'])`.
   - Loop `stock_opname_items`:
     - Jika `diff_qty > 0`: panggil `InventoryService::stockIn($productId, $diffQty, abs($diffValue), 'opname_adjustment', 'stock_opnames', $opnameId, $opname['opname_no'], $opname['opname_date'] . ' ' . date('H:i:s'), $approverId, $item['reason'] ?: 'Penyesuaian stok opname (+)', false)`.
     - Jika `diff_qty < 0`: panggil `InventoryService::stockOut($productId, abs($diffQty), 'opname_adjustment', 'stock_opnames', $opnameId, $opname['opname_no'], $opname['opname_date'] . ' ' . date('H:i:s'), $approverId, $item['reason'] ?: 'Penyesuaian stok opname (-)')`.
   - Update `stock_opnames`: `status = 'approved'`, `approved_by = $approverId`, `approved_at = now`.
   - Commit & catat `AuditLogModel`.

### 4.2 Update `StockOpnameController`
- Hubungkan `store()` dan `approve($id)` ke `StockOpnameService`.

---

## TAHAP 5: PROSES BISNIS RETUR PENJUALAN & PEMBELIAN (`ReturnService` & `ReturnController`)

### 5.1 `app/Services/ReturnService.php`
Alur status sesuai Tabel 4.4 Proposal:
- **Kasir/Admin mengajukan (`store`)** -> `status = 'pending'`.
- **Admin memproses (`process`)** -> `status = 'processed'`, `processed_by = $adminId`.
- **Pemilik menyetujui (`approve`)** -> `status = 'approved'`, `approved_by = $pemilikId`, `approved_at = now` -> **baru pada saat `approved` dampak stok, HPP, kas, dan utang/piutang dieksekusi secara atomik!**

Aturan wajib di `createReturn(array $payload, int $userId): int`:
1. Cek `PeriodService::assertDateOpen($returnDate)`.
2. Validasi referensi transaksi asal (`sales` jika `return_type = 'sale'`, `purchases` jika `return_type = 'purchase'`) harus ada dan berstatus `'posted'`.
3. Validasi setiap item retur (Skenario T07):
   - Ambil baris item asal (`sale_items` atau `purchase_items`) berdasarkan `reference_item_id`.
   - Hitung `base_qty = round($qty * $originItem['conversion_factor'], 4)`.
   - Hitung `max_returnable = round((float)$originItem['base_qty'] - (float)$originItem['returned_base_qty'], 4)`.
   - Jika `$base_qty <= 0` atau `$base_qty > $max_returnable + 0.00001`: **TOLAK** dengan pesan `'Jumlah retur melebihi sisa jumlah transaksi asal.'`.
   - Hitung proporsi harga & HPP historis dari item asal:
     - Untuk **retur penjualan**:
       - `unit_price = (float)$originItem['unit_price']` (atau prorata subtotal / qty asal).
       - `subtotal = round(($base_qty / (float)$originItem['base_qty']) * (float)$originItem['subtotal'], 2)`.
       - `unit_cost = (float)$originItem['historical_avg_cost']`.
       - `cogs_amount = ($itemCondition === 'resellable') ? round($base_qty * $unit_cost, 2) : 0.00`.
     - Untuk **retur pembelian**:
       - `subtotal = round(($base_qty / (float)$originItem['base_qty']) * (float)$originItem['subtotal'], 2)`.
       - `unit_cost = (float)$originItem['base_unit_cost']`.
       - `cogs_amount = 0.00`.
4. Simpan header `returns` (`status = 'pending'`) dan detail `return_items` dalam transaksi DB, catat `AuditLogModel`.

Aturan wajib di `approveReturn(int $returnId, int $approverId): void`:
1. Mulai transaksi DB.
2. Validasi `returns.status` adalah `'pending'` atau `'processed'`, cek `PeriodService::assertDateOpen($ret['return_date'])`.
3. Re-validasi `returned_base_qty + base_qty <= originItem.base_qty` (mencegah double approval / melebihi asal).
4. **Jika `return_type === 'sale'` (Skenario T06):**
   - Loop `return_items`:
     - Update `sale_items.returned_base_qty = returned_base_qty + base_qty`.
     - Jika `item_condition === 'resellable'`:
       - Panggil `InventoryService::stockIn($productId, $baseQty, $cogsAmount, 'sales_return', 'returns', $returnId, $ret['return_no'], $ret['return_date'] . ' ' . date('H:i:s'), $approverId, "Retur jual layak jual {$ret['return_no']}", true)` -> **stok kembali pada biaya asal & HPP dibalik**.
     - Jika `item_condition === 'damaged'`:
       - Stok layak jual TIDAK bertambah (hanya tercatat sebagai retur rusak).
   - Dampak Keuangan Retur Penjualan:
     - Jika `settlement_method === 'reduce_debt'`: cari `receivables` milik `sale_id`; kurangi `remaining_amount` sebesar `min(remaining_amount, total_amount)`, update `status` (`paid` jika 0, `partial` jika masih ada). Jika masih ada kelebihan refund, catat `cash_entries` keluar (`sales_return`).
     - Jika `settlement_method === 'cash'`: insert `cash_entries` (`entry_type = 'out'`, `category = 'sales_return'`, `amount = total_amount`).
5. **Jika `return_type === 'purchase'` (Skenario T12):**
   - Loop `return_items`:
     - Update `purchase_items.returned_base_qty = returned_base_qty + base_qty`.
     - Panggil `InventoryService::stockOut($productId, $baseQty, 'purchase_return', 'returns', $returnId, $ret['return_no'], $ret['return_date'] . ' ' . date('H:i:s'), $approverId, "Retur pembelian {$ret['return_no']}", (float)$item['unit_cost'])`.
   - Dampak Keuangan Retur Pembelian:
     - Jika `settlement_method === 'reduce_debt'`: cari `payables` milik `purchase_id`; kurangi `remaining_amount` sebesar `min(remaining_amount, total_amount)`, update `status`. Kelebihannya dicatat sebagai `cash_entries` masuk (`purchase_return`).
     - Jika `settlement_method === 'cash'`: insert `cash_entries` (`entry_type = 'in'`, `category = 'purchase_return'`, `amount = total_amount`).
6. Update `returns`: `status = 'approved'`, `approved_by = $approverId`, `approved_at = now`.
7. Commit & catat `AuditLogModel`.

### 5.2 Update `ReturnController` & `app/Views/returns/create.php`
- Tambahkan route AJAX GET (misal `GET retur/transaksi-items` dengan filter `auth`, `role:kasir,admin`) atau kirim data item transaksi asal ke view `returns/create.php` agar saat user memilih jenis retur + referensi transaksi asal, **daftar item yang muncul otomatis berasal dari `sale_items` / `purchase_items` transaksi tersebut lengkap dengan `reference_item_id`, `unit_id`, dan batas maksimal sisa retur**.
- Hubungkan `store()`, `process($id)`, dan `approve($id)` ke `ReturnService`.

---

## TAHAP 6: PROSES BISNIS UTANG, PIUTANG, KAS & BIAYA (`PaymentService`, `FinanceService`)

### 6.1 `app/Services/PaymentService.php`
1. `payReceivable(int $receivableId, array $payload, int $userId): int` **(Skenario T05)**:
   - Validasi `payment_date` (`PeriodService::assertDateOpen`), `amount > 0`, `payment_method` (`tunai`/`transfer`).
   - Mulai transaksi DB & kunci baris `receivables` (`FOR UPDATE`).
   - Validasi `status` adalah `'unpaid'` atau `'partial'`, dan `$amount <= (float)$rec['remaining_amount'] + 0.001`.
   - Generate `payment_no` (`PAY-YYYYMMDD-XXX`).
   - Insert ke `payments` (`payment_for = 'receivable'`, `reference_id = $receivableId`).
   - Update `receivables`:
     - `paid_amount = round($rec['paid_amount'] + $amount, 2)`
     - `remaining_amount = round($rec['total_amount'] - $newPaid, 2)` *(atau `max(0, round($rec['remaining_amount'] - $amount, 2))`)*
     - `status = ($newRemaining <= 0) ? 'paid' : 'partial'`
   - Insert ke `cash_entries` (`entry_type = 'in'`, `category = 'receivable_payment'`, `amount = $amount`, `reference_table = 'payments'`, `reference_id = $paymentId`).
   - **JANGAN** menambah baris `sales` atau pendapatan!
   - Commit & catat `AuditLogModel`.
2. `payPayable(int $payableId, array $payload, int $userId): int` **(Skenario T12)**:
   - Sama seperti `payReceivable`, namun terhadap tabel `payables` dan insert `cash_entries` (`entry_type = 'out'`, `category = 'payable_payment'`).
   - **JANGAN** menambah baris `expenses` atau beban!

### 6.2 `app/Services/FinanceService.php`
1. `createCashEntry(array $payload, int $userId): int`:
   - Cek `PeriodService::assertDateOpen($entryDate)`.
   - Validasi `category` (`capital`, `prive`, `adjustment`), `amount > 0`.
   - Enforce arah kas yang konsisten: `capital` wajib `'in'`, `prive` wajib `'out'`.
   - Generate `entry_no` (`KAS-YYYYMMDD-XXX`), insert ke `cash_entries`, catat `AuditLogModel`.
2. `createExpense(array $payload, int $userId): int` **(Skenario T08)**:
   - Cek `PeriodService::assertDateOpen($expenseDate)`.
   - Validasi `expense_category_id` ada, `amount > 0`, `payment_status` (`paid`/`unpaid`).
   - Mulai transaksi DB.
   - Generate `expense_no` (`EXP-YYYYMMDD-XXX`), insert ke `expenses`.
   - Jika `payment_status === 'paid'`: insert ke `cash_entries` (`entry_type = 'out'`, `category = 'expense'`, `amount = $amount`, `reference_table = 'expenses'`, `reference_id = $expenseId`).
   - Commit & catat `AuditLogModel`.

### 6.3 Hubungkan Controllers Keuangan
- `ReceivableController::pay($id)` -> `PaymentService::payReceivable(...)`
- `PayableController::pay($id)` -> `PaymentService::payPayable(...)`
- `Finance\CashController::store()` -> `FinanceService::createCashEntry(...)`
- `Finance\ExpenseController::store()` -> `FinanceService::createExpense(...)`
- `Finance\PeriodController::close($id)` -> `PeriodService::closePeriod(...)`

---

## TAHAP 7: VERIFIKASI OTOMATIS, REKONSILIASI HPP & LABA RUGI (WAJIB LULUS 100%)

### 7.1 Buat PHPUnit / Integration Test (`tests/feature/BusinessProcessTest.php`)
Buat file pengujian otomatis yang menguji **SELURUH proses bisnis & angka simulasi proposal** (menggunakan database test/transaksi rollback agar tidak mengotori data produksi, atau menggunakan PHPUnit test suite CI4):

1. **Test Rekonsiliasi Tabel 4.8 Proposal (Selisih WAJIB = Rp 0):**
   - Produk uji dengan stok awal `10 unit`, `avg_cost = 50000` (Nilai persediaan awal = `Rp500.000`).
   - Pembelian tunai `10 unit × Rp60.000` (`Rp600.000`) -> assert `stock_qty == 20`, `avg_cost == 55000.0000`.
   - Penjualan kredit `5 unit × Rp80.000` (`Rp400.000`) -> assert `stock_qty == 15`, `sale.total_cogs == 275000.00`, `receivable.remaining_amount == 400000.00`.
   - Pelunasan sebagian piutang `Rp100.000` -> assert `receivable.remaining_amount == 300000.00`, `receivable.status == 'partial'`, kas bertambah `Rp100.000`, pendapatan penjualan tetap `Rp400.000`.
   - Biaya operasional tunai `Rp50.000` -> assert `expenses` & `cash_entries` keluar `Rp50.000`.
   - Hitung Laba Rugi:
     - `Penjualan Bersih == 400000`
     - `HPP Bersih == 275000`
     - `Laba Kotor == 125000`
     - `Laba Sebelum Pajak == 75000`
     - `Persediaan Akhir == 15 unit` & `Nilai Persediaan Akhir == 825000`
2. **Test Skenario Kritis Black Box (Tabel 4.7 Proposal):**
   - **T04:** Penjualan melebihi stok -> ditolak (`\RuntimeException`), stok & jumlah baris `sales` tidak berubah.
   - **T06:** Retur penjualan layak jual (`resellable`) disetujui -> stok kembali bertambah, HPP dibalik (`total_cogs_reversed` terisi).
   - **T07:** Retur melebihi jumlah transaksi asal -> ditolak.
   - **T11:** Konversi dus ke buah (`1 dus = 6 pcs`) -> pembelian 2 dus menambah stok sebanyak `12 pcs`; penjualan 1 dus mengurangi stok sebanyak `6 pcs`.
   - **T12:** Retur pembelian & pembayaran utang -> stok berkurang, saldo utang turun, kas tercatat sesuai aturan.
   - **Periode Tertutup:** Setelah `PeriodService::closePeriod(...)`, transaksi pada tanggal periode tersebut ditolak.

### 7.2 Perintah Verifikasi CLI (Wajib Dijalankan di PowerShell)
1. Cek sintaks seluruh file PHP di `app/` dan `tests/`:
   ```powershell
   $err = 0; Get-ChildItem -Path app, tests -Filter *.php -Recurse | ForEach-Object { $out = php -l $_.FullName 2>&1; if ($LASTEXITCODE -ne 0) { Write-Output $out; $err++ } }; Write-Output "PHP_LINT_ERRORS=$err"
   ```
2. Cek route terdaftar:
   ```powershell
   php spark routes
   ```
3. Jalankan skrip/test verifikasi proses bisnis & rekonsiliasi:
   ```powershell
   vendor\bin\phpunit tests\feature\BusinessProcessTest.php
   ```
   *(Catatan: Jika `tests/feature/BusinessProcessTest.php` menggunakan MySQL atau SQLite `:memory:`, pastikan seluruh migrasi kompatibel atau arahkan test ke koneksi yang bersih & rollback setelah test. Pastikan hasil akhir: **0 failures, 0 errors**.)*

### 7.3 Laporan Akhir yang Wajib Anda Berikan
1. Daftar semua file `app/Services/*.php` yang dibuat dan controller/view yang diperbarui.
2. Hasil `php -l` (`PHP_LINT_ERRORS=0`) dan `php spark routes`.
3. Hasil lengkap pengujian otomatis `BusinessProcessTest` beserta bukti angka rekonsiliasi Tabel 4.8 (**selisih Rp 0** untuk Stok Akhir, Biaya Rata-rata, HPP, Piutang, Laba Kotor, Laba Sebelum Pajak, dan Nilai Persediaan Akhir).
