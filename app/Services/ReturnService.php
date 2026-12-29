<?php

namespace App\Services;

use App\Models\AuditLogModel;

class ReturnService
{
    private PeriodService $periodService;
    private InventoryService $inventoryService;

    public function __construct()
    {
        $this->periodService    = new PeriodService();
        $this->inventoryService = new InventoryService();
    }

    public function createReturn(array $payload, int $userId): int
    {
        $returnType       = ($payload['return_type'] ?? 'sale') === 'purchase' ? 'purchase' : 'sale';
        $referenceId      = (int) ($payload['reference_id'] ?? 0);
        $returnDate       = trim((string) ($payload['return_date'] ?? date('Y-m-d')));
        $settlementMethod = ($payload['settlement_method'] ?? 'cash') === 'reduce_debt' ? 'reduce_debt' : 'cash';
        $reason           = trim((string) ($payload['reason'] ?? '')) ?: null;
        $items            = (array) ($payload['items'] ?? []);

        $this->periodService->assertDateOpen($returnDate);

        if ($referenceId <= 0) {
            throw new \RuntimeException('Transaksi asal wajib dipilih.');
        }

        if (empty($items)) {
            throw new \RuntimeException('Minimal harus ada 1 item yang diretur.');
        }

        $db = db_connect();

        if ($returnType === 'sale') {
            $origin = $db->table('sales')->where('id', $referenceId)->where('status', 'posted')->get()->getRowArray();
            if (!$origin) {
                throw new \RuntimeException('Transaksi penjualan asal tidak ditemukan atau berstatus void.');
            }
            $referenceNo = $origin['invoice_no'];
        } else {
            $origin = $db->table('purchases')->where('id', $referenceId)->where('status', 'posted')->get()->getRowArray();
            if (!$origin) {
                throw new \RuntimeException('Transaksi pembelian asal tidak ditemukan atau berstatus void.');
            }
            $referenceNo = $origin['purchase_no'];
        }

        $db->transBegin();

        try {
            $returnNo = trim((string) ($payload['return_no'] ?? ''));
            if ($returnNo === '') {
                $returnNo = NumberGeneratorService::generate('returns', 'return_no', 'RTR', $returnDate);
            } else {
                $dup = $db->table('returns')->where('return_no', $returnNo)->get()->getRowArray();
                if ($dup) {
                    throw new \RuntimeException("Nomor retur {$returnNo} sudah digunakan.");
                }
            }

            $preparedItems    = [];
            $totalAmount      = 0.0;
            $totalCogsReverse = 0.0;

            foreach ($items as $row) {
                $refItemId     = (int) ($row['reference_item_id'] ?? 0);
                $qty           = (float) ($row['qty'] ?? 0);
                $itemCondition = ($row['item_condition'] ?? 'resellable') === 'damaged' ? 'damaged' : 'resellable';

                if ($refItemId <= 0 || $qty <= 0) {
                    continue;
                }

                if ($returnType === 'sale') {
                    $originItem = $db->table('sale_items')
                        ->where('id', $refItemId)
                        ->where('sale_id', $referenceId)
                        ->get()->getRowArray();
                } else {
                    $originItem = $db->table('purchase_items')
                        ->where('id', $refItemId)
                        ->where('purchase_id', $referenceId)
                        ->get()->getRowArray();
                }

                if (!$originItem) {
                    throw new \RuntimeException("Item transaksi asal (ID {$refItemId}) tidak ditemukan.");
                }

                $factor        = (float) $originItem['conversion_factor'];
                $baseQty       = round($qty * $factor, 4);
                $maxReturnable = round((float) $originItem['base_qty'] - (float) $originItem['returned_base_qty'], 4);

                if ($baseQty <= 0 || $baseQty > $maxReturnable + 0.00001) {
                    throw new \RuntimeException('Jumlah retur melebihi sisa jumlah transaksi asal.');
                }

                $originBaseQty = (float) $originItem['base_qty'];
                $subtotal      = round(($baseQty / $originBaseQty) * (float) $originItem['subtotal'], 2);

                if ($returnType === 'sale') {
                    $unitPrice  = (float) $originItem['unit_price'];
                    $unitCost   = (float) $originItem['historical_avg_cost'];
                    $cogsAmount = $itemCondition === 'resellable' ? round($baseQty * $unitCost, 2) : 0.00;
                } else {
                    $unitPrice  = (float) $originItem['unit_cost'];
                    $unitCost   = (float) $originItem['base_unit_cost'];
                    $cogsAmount = 0.00;
                }

                $preparedItems[] = [
                    'reference_item_id' => $refItemId,
                    'product_id'        => (int) $originItem['product_id'],
                    'unit_id'           => (int) $originItem['unit_id'],
                    'qty'               => round($qty, 4),
                    'conversion_factor' => $factor,
                    'base_qty'          => $baseQty,
                    'item_condition'    => $itemCondition,
                    'unit_price'        => round($unitPrice, 2),
                    'unit_cost'         => round($unitCost, 4),
                    'subtotal'          => $subtotal,
                    'cogs_amount'       => $cogsAmount,
                ];

                $totalAmount      = round($totalAmount + $subtotal, 2);
                $totalCogsReverse = round($totalCogsReverse + $cogsAmount, 2);
            }

            if (empty($preparedItems)) {
                throw new \RuntimeException('Minimal harus ada 1 item retur dengan qty > 0.');
            }

            $now = date('Y-m-d H:i:s');
            $db->table('returns')->insert([
                'return_no'           => $returnNo,
                'return_type'         => $returnType,
                'reference_id'        => $referenceId,
                'reference_no'        => $referenceNo,
                'return_date'         => $returnDate,
                'requested_by'        => $userId,
                'processed_by'        => null,
                'approved_by'         => null,
                'settlement_method'   => $settlementMethod,
                'total_amount'        => $totalAmount,
                'total_cogs_reversed' => $totalCogsReverse,
                'status'              => 'pending',
                'reason'              => $reason,
                'approved_at'         => null,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
            $returnId = (int) $db->insertID();

            foreach ($preparedItems as $item) {
                $item['return_id'] = $returnId;
                $db->table('return_items')->insert($item);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Terjadi kesalahan basis data saat menyimpan pengajuan retur.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        AuditLogModel::record(
            'returns',
            'return_requested',
            "Mengajukan retur {$returnNo} untuk {$referenceNo}",
            'returns',
            $returnId
        );

        return $returnId;
    }

    public function processReturn(int $returnId, int $adminId): void
    {
        $db  = db_connect();
        $ret = $db->table('returns')->where('id', $returnId)->get()->getRowArray();

        if (!$ret) {
            throw new \RuntimeException('Data retur tidak ditemukan.');
        }

        if ($ret['status'] !== 'pending') {
            throw new \RuntimeException('Hanya retur berstatus pending yang dapat diproses.');
        }

        $db->table('returns')->where('id', $returnId)->update([
            'status'       => 'processed',
            'processed_by' => $adminId,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        AuditLogModel::record(
            'returns',
            'return_processed',
            "Memproses retur {$ret['return_no']}",
            'returns',
            $returnId
        );
    }

    public function approveReturn(int $returnId, int $approverId): void
    {
        $db = db_connect();
        $db->transBegin();

        try {
            $lock = $db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
            $ret  = $db->query('SELECT * FROM returns WHERE id = ?' . $lock, [$returnId])->getRowArray();
            if (!$ret) {
                throw new \RuntimeException('Data retur tidak ditemukan.');
            }

            if (!in_array($ret['status'], ['pending', 'processed'], true)) {
                throw new \RuntimeException('Retur sudah disetujui atau ditolak sebelumnya.');
            }

            $this->periodService->assertDateOpen($ret['return_date']);

            $items            = $db->table('return_items')->where('return_id', $returnId)->get()->getResultArray();
            $movementDatetime = $ret['return_date'] . ' ' . date('H:i:s');
            $now              = date('Y-m-d H:i:s');

            if ($ret['return_type'] === 'sale') {
                foreach ($items as $item) {
                    $originItem = $db->query('SELECT * FROM sale_items WHERE id = ?' . $lock, [$item['reference_item_id']])->getRowArray();
                    if (!$originItem) {
                        throw new \RuntimeException('Item penjualan asal tidak ditemukan.');
                    }

                    $newReturned = round((float) $originItem['returned_base_qty'] + (float) $item['base_qty'], 4);
                    if ($newReturned > (float) $originItem['base_qty'] + 0.00001) {
                        throw new \RuntimeException('Jumlah retur melebihi sisa jumlah transaksi asal.');
                    }

                    $db->table('sale_items')->where('id', $originItem['id'])->update([
                        'returned_base_qty' => $newReturned,
                    ]);

                    if ($item['item_condition'] === 'resellable') {
                        $this->inventoryService->stockIn(
                            (int) $item['product_id'],
                            (float) $item['base_qty'],
                            (float) $item['cogs_amount'],
                            'sales_return',
                            'returns',
                            $returnId,
                            $ret['return_no'],
                            $movementDatetime,
                            $approverId,
                            "Retur penjualan layak jual {$ret['return_no']}",
                            true
                        );
                    }
                }

                $cashRefund = (float) $ret['total_amount'];
                if ($ret['settlement_method'] === 'reduce_debt') {
                    $rec = $db->query('SELECT * FROM receivables WHERE sale_id = ?' . $lock, [$ret['reference_id']])->getRowArray();
                    if ($rec && (float) $rec['remaining_amount'] > 0) {
                        $deduct       = min((float) $rec['remaining_amount'], $cashRefund);
                        $newRemaining = round((float) $rec['remaining_amount'] - $deduct, 2);
                        $newPaid      = round((float) $rec['paid_amount'] + $deduct, 2);
                        $db->table('receivables')->where('id', $rec['id'])->update([
                            'paid_amount'      => $newPaid,
                            'remaining_amount' => $newRemaining,
                            'status'           => $newRemaining <= 0 ? 'paid' : 'partial',
                            'updated_at'       => $now,
                        ]);
                        $cashRefund = round($cashRefund - $deduct, 2);
                    }
                }

                if ($cashRefund > 0) {
                    $entryNo = NumberGeneratorService::generate('cash_entries', 'entry_no', 'KAS', $ret['return_date']);
                    $db->table('cash_entries')->insert([
                        'entry_no'        => $entryNo,
                        'entry_date'      => $ret['return_date'],
                        'entry_type'      => 'out',
                        'category'        => 'sales_return',
                        'amount'          => $cashRefund,
                        'reference_table' => 'returns',
                        'reference_id'    => $returnId,
                        'description'     => "Pengembalian kas retur penjualan {$ret['return_no']}",
                        'user_id'         => $approverId,
                        'created_at'      => $now,
                    ]);
                }
            } else {
                foreach ($items as $item) {
                    $originItem = $db->query('SELECT * FROM purchase_items WHERE id = ?' . $lock, [$item['reference_item_id']])->getRowArray();
                    if (!$originItem) {
                        throw new \RuntimeException('Item pembelian asal tidak ditemukan.');
                    }

                    $newReturned = round((float) $originItem['returned_base_qty'] + (float) $item['base_qty'], 4);
                    if ($newReturned > (float) $originItem['base_qty'] + 0.00001) {
                        throw new \RuntimeException('Jumlah retur pembelian melebihi sisa jumlah transaksi asal.');
                    }

                    $db->table('purchase_items')->where('id', $originItem['id'])->update([
                        'returned_base_qty' => $newReturned,
                    ]);

                    $this->inventoryService->stockOut(
                        (int) $item['product_id'],
                        (float) $item['base_qty'],
                        'purchase_return',
                        'returns',
                        $returnId,
                        $ret['return_no'],
                        $movementDatetime,
                        $approverId,
                        "Retur pembelian {$ret['return_no']}",
                        (float) $item['unit_cost']
                    );
                }

                $cashIn = (float) $ret['total_amount'];
                if ($ret['settlement_method'] === 'reduce_debt') {
                    $pay = $db->query('SELECT * FROM payables WHERE purchase_id = ?' . $lock, [$ret['reference_id']])->getRowArray();
                    if ($pay && (float) $pay['remaining_amount'] > 0) {
                        $deduct       = min((float) $pay['remaining_amount'], $cashIn);
                        $newRemaining = round((float) $pay['remaining_amount'] - $deduct, 2);
                        $newPaid      = round((float) $pay['paid_amount'] + $deduct, 2);
                        $db->table('payables')->where('id', $pay['id'])->update([
                            'paid_amount'      => $newPaid,
                            'remaining_amount' => $newRemaining,
                            'status'           => $newRemaining <= 0 ? 'paid' : 'partial',
                            'updated_at'       => $now,
                        ]);
                        $cashIn = round($cashIn - $deduct, 2);
                    }
                }

                if ($cashIn > 0) {
                    $entryNo = NumberGeneratorService::generate('cash_entries', 'entry_no', 'KAS', $ret['return_date']);
                    $db->table('cash_entries')->insert([
                        'entry_no'        => $entryNo,
                        'entry_date'      => $ret['return_date'],
                        'entry_type'      => 'in',
                        'category'        => 'purchase_return',
                        'amount'          => $cashIn,
                        'reference_table' => 'returns',
                        'reference_id'    => $returnId,
                        'description'     => "Penerimaan kas retur pembelian {$ret['return_no']}",
                        'user_id'         => $approverId,
                        'created_at'      => $now,
                    ]);
                }
            }

            $db->table('returns')->where('id', $returnId)->update([
                'status'      => 'approved',
                'approved_by' => $approverId,
                'approved_at' => $now,
                'updated_at'  => $now,
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Terjadi kesalahan basis data saat menyetujui retur.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        AuditLogModel::record(
            'returns',
            'return_approved',
            "Menyetujui retur {$ret['return_no']}",
            'returns',
            $returnId
        );
    }
}
