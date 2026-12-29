<?php

namespace App\Services;

use App\Models\AuditLogModel;

class PurchaseService
{
    private PeriodService $periodService;
    private InventoryService $inventoryService;

    public function __construct()
    {
        $this->periodService    = new PeriodService();
        $this->inventoryService = new InventoryService();
    }

    public function createPurchase(array $payload, int $userId): int
    {
        $supplierId   = (int) ($payload['supplier_id'] ?? 0);
        $purchaseDate = trim((string) ($payload['purchase_date'] ?? date('Y-m-d')));
        $paymentType  = ($payload['payment_type'] ?? 'tunai') === 'kredit' ? 'kredit' : 'tunai';
        $dueDate      = !empty($payload['due_date']) ? trim((string) $payload['due_date']) : null;
        $notes        = trim((string) ($payload['notes'] ?? '')) ?: null;
        $items        = (array) ($payload['items'] ?? []);

        if ($supplierId <= 0) {
            throw new \RuntimeException('Pemasok wajib dipilih.');
        }

        $this->periodService->assertDateOpen($purchaseDate);

        if (empty($items)) {
            throw new \RuntimeException('Minimal harus ada 1 item pembelian.');
        }

        $db = db_connect();
        $supplier = $db->table('suppliers')->where('id', $supplierId)->get()->getRowArray();
        if (!$supplier) {
            throw new \RuntimeException('Data pemasok tidak ditemukan.');
        }

        $db->transBegin();

        try {
            $purchaseNo = trim((string) ($payload['purchase_no'] ?? ''));
            if ($purchaseNo === '') {
                $purchaseNo = NumberGeneratorService::generate('purchases', 'purchase_no', 'PO', $purchaseDate);
            } else {
                $dup = $db->table('purchases')->where('purchase_no', $purchaseNo)->get()->getRowArray();
                if ($dup) {
                    throw new \RuntimeException("Nomor pembelian {$purchaseNo} sudah digunakan.");
                }
            }

            $preparedItems = [];
            $subtotal      = 0.0;

            foreach ($items as $row) {
                $productId    = (int) ($row['product_id'] ?? 0);
                $unitId       = (int) ($row['unit_id'] ?? 0);
                $qty          = (float) ($row['qty'] ?? 0);
                $unitCost     = (float) ($row['unit_cost'] ?? 0);
                $itemDiscount = max(0.0, (float) ($row['discount_amount'] ?? 0));

                if ($productId <= 0 || $unitId <= 0 || $qty <= 0 || $unitCost < 0) {
                    throw new \RuntimeException('Data item pembelian tidak valid (barang, satuan, qty > 0, dan biaya >= 0 wajib diisi).');
                }

                $resolved     = $this->inventoryService->resolveConversion($productId, $unitId);
                $factor       = $resolved['conversion_factor'];
                $baseQty      = round($qty * $factor, 4);
                $itemSubtotal = round(max(0.0, ($qty * $unitCost) - $itemDiscount), 2);
                $baseUnitCost = round($itemSubtotal / $baseQty, 4);

                $preparedItems[] = [
                    'product_id'        => $productId,
                    'unit_id'           => $unitId,
                    'qty'               => round($qty, 4),
                    'conversion_factor' => $factor,
                    'base_qty'          => $baseQty,
                    'unit_cost'         => round($unitCost, 4),
                    'base_unit_cost'    => $baseUnitCost,
                    'discount_amount'   => round($itemDiscount, 2),
                    'subtotal'          => $itemSubtotal,
                ];
                $subtotal = round($subtotal + $itemSubtotal, 2);
            }

            $discountAmount = min($subtotal, max(0.0, (float) ($payload['discount_amount'] ?? 0)));
            $totalAmount    = round($subtotal - $discountAmount, 2);

            if ($paymentType === 'tunai') {
                $paidAmount = $totalAmount;
                $dueDate    = null;
            } else {
                $paidAmount = min($totalAmount, max(0.0, (float) ($payload['paid_amount'] ?? 0)));
            }

            $now = date('Y-m-d H:i:s');
            $db->table('purchases')->insert([
                'purchase_no'     => $purchaseNo,
                'supplier_id'     => $supplierId,
                'user_id'         => $userId,
                'approved_by'     => null,
                'purchase_date'   => $purchaseDate,
                'payment_type'    => $paymentType,
                'due_date'        => $dueDate,
                'subtotal'        => $subtotal,
                'discount_amount' => round($discountAmount, 2),
                'total_amount'    => $totalAmount,
                'paid_amount'     => round($paidAmount, 2),
                'status'          => 'posted',
                'notes'           => $notes,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $purchaseId = (int) $db->insertID();

            $movementDatetime = $purchaseDate . ' ' . date('H:i:s');
            foreach ($preparedItems as $item) {
                $effectiveCostTotal = $subtotal > 0
                    ? round($item['subtotal'] - (($item['subtotal'] / $subtotal) * $discountAmount), 2)
                    : $item['subtotal'];
                $effectiveBaseUnitCost = round($effectiveCostTotal / $item['base_qty'], 4);

                $db->table('purchase_items')->insert([
                    'purchase_id'       => $purchaseId,
                    'product_id'        => $item['product_id'],
                    'unit_id'           => $item['unit_id'],
                    'qty'               => $item['qty'],
                    'conversion_factor' => $item['conversion_factor'],
                    'base_qty'          => $item['base_qty'],
                    'unit_cost'         => $item['unit_cost'],
                    'base_unit_cost'    => $effectiveBaseUnitCost,
                    'discount_amount'   => $item['discount_amount'],
                    'subtotal'          => $item['subtotal'],
                    'returned_base_qty' => 0.0000,
                    'created_at'        => $now,
                ]);

                $this->inventoryService->stockIn(
                    $item['product_id'],
                    $item['base_qty'],
                    $effectiveCostTotal,
                    'purchase',
                    'purchases',
                    $purchaseId,
                    $purchaseNo,
                    $movementDatetime,
                    $userId,
                    "Pembelian {$purchaseNo}",
                    true
                );
            }

            if ($paidAmount > 0) {
                $entryNo = NumberGeneratorService::generate('cash_entries', 'entry_no', 'KAS', $purchaseDate);
                $db->table('cash_entries')->insert([
                    'entry_no'        => $entryNo,
                    'entry_date'      => $purchaseDate,
                    'entry_type'      => 'out',
                    'category'        => 'purchase',
                    'amount'          => round($paidAmount, 2),
                    'reference_table' => 'purchases',
                    'reference_id'    => $purchaseId,
                    'description'     => "Pembayaran pembelian {$purchaseNo}",
                    'user_id'         => $userId,
                    'created_at'      => $now,
                ]);
            }

            $remaining = round($totalAmount - $paidAmount, 2);
            if ($paymentType === 'kredit' && $remaining > 0) {
                $db->table('payables')->insert([
                    'purchase_id'      => $purchaseId,
                    'supplier_id'      => $supplierId,
                    'total_amount'     => $totalAmount,
                    'paid_amount'      => round($paidAmount, 2),
                    'remaining_amount' => $remaining,
                    'due_date'         => $dueDate,
                    'status'           => $paidAmount > 0 ? 'partial' : 'unpaid',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Terjadi kesalahan basis data saat menyimpan pembelian.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        AuditLogModel::record(
            'purchases',
            'purchase_created',
            "Mencatat pembelian {$purchaseNo} senilai " . number_format($totalAmount, 2, '.', ''),
            'purchases',
            $purchaseId,
            null,
            ['purchase_no' => $purchaseNo, 'total_amount' => $totalAmount, 'payment_type' => $paymentType]
        );

        return $purchaseId;
    }

    public function approvePurchase(int $purchaseId, int $approverId): void
    {
        $db       = db_connect();
        $purchase = $db->table('purchases')->where('id', $purchaseId)->get()->getRowArray();

        if (!$purchase) {
            throw new \RuntimeException('Data pembelian tidak ditemukan.');
        }

        if ($purchase['status'] === 'void') {
            throw new \RuntimeException('Pembelian yang sudah void tidak dapat disetujui.');
        }

        $db->table('purchases')->where('id', $purchaseId)->update([
            'approved_by' => $approverId,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        AuditLogModel::record(
            'purchases',
            'purchase_approved',
            "Menyetujui pembelian {$purchase['purchase_no']}",
            'purchases',
            $purchaseId
        );
    }
}
