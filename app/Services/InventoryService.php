<?php

namespace App\Services;

class InventoryService
{
    private function lockClause($db): string
    {
        return $db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
    }

    public function resolveConversion(int $productId, int $unitId): array
    {
        $db      = db_connect();
        $product = $db->query('SELECT * FROM products WHERE id = ?' . $this->lockClause($db), [$productId])->getRowArray();

        if (!$product) {
            throw new \RuntimeException("Barang dengan ID {$productId} tidak ditemukan.");
        }

        if ($unitId === (int) $product['base_unit_id']) {
            return [
                'product'           => $product,
                'conversion_factor' => 1.0,
                'sell_price'        => (float) $product['sell_price'],
            ];
        }

        $conv = $db->table('product_unit_conversions')
            ->where('product_id', $productId)
            ->where('unit_id', $unitId)
            ->get()
            ->getRowArray();

        if (!$conv) {
            throw new \RuntimeException("Satuan yang dipilih tidak terdaftar untuk barang {$product['code']} - {$product['name']}.");
        }

        $factor    = (float) $conv['conversion_factor'];
        $sellPrice = $conv['sell_price'] !== null
            ? (float) $conv['sell_price']
            : round((float) $product['sell_price'] * $factor, 2);

        return [
            'product'           => $product,
            'conversion_factor' => $factor,
            'sell_price'        => $sellPrice,
        ];
    }

    public function stockIn(
        int $productId,
        float $baseQty,
        float $totalCostValue,
        string $movementType,
        string $refTable,
        int $refId,
        string $refNo,
        string $movementDate,
        ?int $userId = null,
        ?string $notes = null,
        bool $recalcAvg = true
    ): array {
        if ($baseQty <= 0) {
            throw new \RuntimeException('Kuantitas stok masuk harus lebih besar dari 0.');
        }

        $db      = db_connect();
        $product = $db->query('SELECT * FROM products WHERE id = ?' . $this->lockClause($db), [$productId])->getRowArray();

        if (!$product) {
            throw new \RuntimeException("Barang dengan ID {$productId} tidak ditemukan.");
        }

        $oldQty = (float) $product['stock_qty'];
        $oldAvg = (float) $product['avg_cost'];
        $oldVal = $oldQty * $oldAvg;

        $newQty = round($oldQty + $baseQty, 4);
        if ($recalcAvg) {
            $newAvg = $newQty > 0 ? round(($oldVal + $totalCostValue) / $newQty, 4) : 0.0;
        } else {
            $newAvg = $oldAvg;
        }

        $unitCost     = $baseQty > 0 ? round($totalCostValue / $baseQty, 4) : $newAvg;
        $balanceValue = round($newQty * $newAvg, 2);
        $now          = date('Y-m-d H:i:s');

        $db->table('products')->where('id', $productId)->update([
            'stock_qty'  => $newQty,
            'avg_cost'   => $newAvg,
            'updated_at' => $now,
        ]);

        $db->table('stock_movements')->insert([
            'product_id'       => $productId,
            'user_id'          => $userId,
            'movement_date'    => $movementDate,
            'movement_type'    => $movementType,
            'direction'        => 'in',
            'reference_table'  => $refTable,
            'reference_id'     => $refId,
            'reference_no'     => $refNo,
            'qty_change'       => round($baseQty, 4),
            'unit_cost'        => $unitCost,
            'value_change'     => round($totalCostValue, 2),
            'balance_qty'      => $newQty,
            'balance_avg_cost' => $newAvg,
            'balance_value'    => $balanceValue,
            'notes'            => $notes,
            'created_at'       => $now,
        ]);

        return [
            'new_qty'      => $newQty,
            'new_avg_cost' => $newAvg,
            'unit_cost'    => $unitCost,
        ];
    }

    public function stockOut(
        int $productId,
        float $baseQty,
        string $movementType,
        string $refTable,
        int $refId,
        string $refNo,
        string $movementDate,
        ?int $userId = null,
        ?string $notes = null,
        ?float $overrideUnitCost = null
    ): array {
        if ($baseQty <= 0) {
            throw new \RuntimeException('Kuantitas stok keluar harus lebih besar dari 0.');
        }

        $db      = db_connect();
        $product = $db->query('SELECT * FROM products WHERE id = ?' . $this->lockClause($db), [$productId])->getRowArray();

        if (!$product) {
            throw new \RuntimeException("Barang dengan ID {$productId} tidak ditemukan.");
        }

        $oldQty = (float) $product['stock_qty'];
        if ($oldQty + 0.00001 < $baseQty) {
            throw new \RuntimeException(
                "Stok tidak mencukupi untuk barang {$product['code']} - {$product['name']} (tersedia: {$oldQty}, diminta: {$baseQty})."
            );
        }

        $oldAvg   = (float) $product['avg_cost'];
        $unitCost = $overrideUnitCost !== null ? round($overrideUnitCost, 4) : $oldAvg;
        $valueOut = round($baseQty * $unitCost, 2);
        $newQty   = max(0.0, round($oldQty - $baseQty, 4));

        if ($overrideUnitCost !== null) {
            $remainingVal = max(0.0, ($oldQty * $oldAvg) - $valueOut);
            $newAvg       = $newQty > 0 ? round($remainingVal / $newQty, 4) : 0.0;
        } else {
            $newAvg = $oldAvg;
        }

        $balanceValue = round($newQty * $newAvg, 2);
        $now          = date('Y-m-d H:i:s');

        $db->table('products')->where('id', $productId)->update([
            'stock_qty'  => $newQty,
            'avg_cost'   => $newAvg,
            'updated_at' => $now,
        ]);

        $db->table('stock_movements')->insert([
            'product_id'       => $productId,
            'user_id'          => $userId,
            'movement_date'    => $movementDate,
            'movement_type'    => $movementType,
            'direction'        => 'out',
            'reference_table'  => $refTable,
            'reference_id'     => $refId,
            'reference_no'     => $refNo,
            'qty_change'       => round($baseQty, 4),
            'unit_cost'        => $unitCost,
            'value_change'     => $valueOut,
            'balance_qty'      => $newQty,
            'balance_avg_cost' => $newAvg,
            'balance_value'    => $balanceValue,
            'notes'            => $notes,
            'created_at'       => $now,
        ]);

        return [
            'unit_cost'    => $unitCost,
            'cogs_total'   => $valueOut,
            'new_qty'      => $newQty,
            'new_avg_cost' => $newAvg,
        ];
    }
}
