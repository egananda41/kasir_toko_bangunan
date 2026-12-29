<?php

namespace App\Services;

use App\Models\AuditLogModel;

class StockOpnameService
{
    private PeriodService $periodService;
    private InventoryService $inventoryService;

    public function __construct()
    {
        $this->periodService    = new PeriodService();
        $this->inventoryService = new InventoryService();
    }

    public function createOpname(array $payload, int $userId): int
    {
        $opnameDate = trim((string) ($payload['opname_date'] ?? date('Y-m-d')));
        $notes      = trim((string) ($payload['notes'] ?? '')) ?: null;
        $items      = (array) ($payload['items'] ?? []);

        $this->periodService->assertDateOpen($opnameDate);

        if (empty($items)) {
            throw new \RuntimeException('Minimal harus ada 1 item pada stok opname.');
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $opnameNo = trim((string) ($payload['opname_no'] ?? ''));
            if ($opnameNo === '') {
                $opnameNo = NumberGeneratorService::generate('stock_opnames', 'opname_no', 'OPN', $opnameDate);
            } else {
                $dup = $db->table('stock_opnames')->where('opname_no', $opnameNo)->get()->getRowArray();
                if ($dup) {
                    throw new \RuntimeException("Nomor stok opname {$opnameNo} sudah digunakan.");
                }
            }

            $now = date('Y-m-d H:i:s');
            $db->table('stock_opnames')->insert([
                'opname_no'   => $opnameNo,
                'opname_date' => $opnameDate,
                'created_by'  => $userId,
                'approved_by' => null,
                'status'      => 'pending',
                'notes'       => $notes,
                'approved_at' => null,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $opnameId = (int) $db->insertID();

            $insertedCount = 0;
            foreach ($items as $row) {
                $productId = (int) ($row['product_id'] ?? 0);
                if ($productId <= 0) {
                    continue;
                }

                $product = $db->table('products')->where('id', $productId)->get()->getRowArray();
                if (!$product) {
                    throw new \RuntimeException("Barang dengan ID {$productId} tidak ditemukan.");
                }

                $systemQty   = (float) $product['stock_qty'];
                $physicalQty = max(0.0, (float) ($row['physical_qty'] ?? $systemQty));
                $diffQty     = round($physicalQty - $systemQty, 4);
                $unitCost    = (float) $product['avg_cost'];
                $diffValue   = round($diffQty * $unitCost, 2);
                $reason      = trim((string) ($row['reason'] ?? '')) ?: null;

                $db->table('stock_opname_items')->insert([
                    'stock_opname_id' => $opnameId,
                    'product_id'      => $productId,
                    'system_qty'      => round($systemQty, 4),
                    'physical_qty'    => round($physicalQty, 4),
                    'diff_qty'        => $diffQty,
                    'unit_cost'       => round($unitCost, 4),
                    'diff_value'      => $diffValue,
                    'reason'          => $reason,
                ]);
                $insertedCount++;
            }

            if ($insertedCount === 0) {
                throw new \RuntimeException('Tidak ada item valid pada pengajuan stok opname.');
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Terjadi kesalahan basis data saat menyimpan stok opname.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        AuditLogModel::record(
            'inventory',
            'opname_created',
            "Mengajukan stok opname {$opnameNo}",
            'stock_opnames',
            $opnameId
        );

        return $opnameId;
    }

    public function approveOpname(int $opnameId, int $approverId): void
    {
        $db = db_connect();
        $db->transBegin();

        try {
            $lock   = $db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
            $opname = $db->query('SELECT * FROM stock_opnames WHERE id = ?' . $lock, [$opnameId])->getRowArray();
            if (!$opname) {
                throw new \RuntimeException('Dokumen stok opname tidak ditemukan.');
            }

            if ($opname['status'] !== 'pending') {
                throw new \RuntimeException('Stok opname sudah diproses sebelumnya.');
            }

            $this->periodService->assertDateOpen($opname['opname_date']);

            $items            = $db->table('stock_opname_items')->where('stock_opname_id', $opnameId)->get()->getResultArray();
            $movementDatetime = $opname['opname_date'] . ' ' . date('H:i:s');

            foreach ($items as $item) {
                $diffQty = (float) $item['diff_qty'];
                if (abs($diffQty) < 0.00001) {
                    continue;
                }

                $productId = (int) $item['product_id'];
                if ($diffQty > 0) {
                    $this->inventoryService->stockIn(
                        $productId,
                        $diffQty,
                        abs((float) $item['diff_value']),
                        'opname_adjustment',
                        'stock_opnames',
                        $opnameId,
                        $opname['opname_no'],
                        $movementDatetime,
                        $approverId,
                        $item['reason'] ?: 'Penyesuaian stok opname (+)',
                        false
                    );
                } else {
                    $this->inventoryService->stockOut(
                        $productId,
                        abs($diffQty),
                        'opname_adjustment',
                        'stock_opnames',
                        $opnameId,
                        $opname['opname_no'],
                        $movementDatetime,
                        $approverId,
                        $item['reason'] ?: 'Penyesuaian stok opname (-)'
                    );
                }
            }

            $now = date('Y-m-d H:i:s');
            $db->table('stock_opnames')->where('id', $opnameId)->update([
                'status'      => 'approved',
                'approved_by' => $approverId,
                'approved_at' => $now,
                'updated_at'  => $now,
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Terjadi kesalahan basis data saat menyetujui stok opname.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        AuditLogModel::record(
            'inventory',
            'opname_approved',
            "Menyetujui stok opname {$opname['opname_no']}",
            'stock_opnames',
            $opnameId
        );
    }
}
