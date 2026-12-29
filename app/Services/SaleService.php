<?php

namespace App\Services;

use App\Models\AuditLogModel;

class SaleService
{
    private PeriodService $periodService;
    private InventoryService $inventoryService;

    public function __construct()
    {
        $this->periodService    = new PeriodService();
        $this->inventoryService = new InventoryService();
    }

    public function createSale(array $payload, int $userId): int
    {
        $saleDate      = trim((string) ($payload['sale_date'] ?? date('Y-m-d H:i:s')));
        $paymentType   = ($payload['payment_type'] ?? 'tunai') === 'kredit' ? 'kredit' : 'tunai';
        $paymentMethod = trim((string) ($payload['payment_method'] ?? ($paymentType === 'kredit' ? 'kredit' : 'tunai')));
        $customerId    = !empty($payload['customer_id']) ? (int) $payload['customer_id'] : null;
        $dueDate       = !empty($payload['due_date']) ? trim((string) $payload['due_date']) : null;
        $notes         = trim((string) ($payload['notes'] ?? '')) ?: null;
        $items         = (array) ($payload['items'] ?? []);
        $paymentsInput = (array) ($payload['payments'] ?? []);

        $dateOnly = substr($saleDate, 0, 10);
        $this->periodService->assertDateOpen($dateOnly);

        if (empty($items)) {
            throw new \RuntimeException('Keranjang belanja masih kosong.');
        }

        $db = db_connect();
        $customer = null;
        if ($customerId !== null) {
            $customer = $db->table('customers')->where('id', $customerId)->get()->getRowArray();
            if (!$customer) {
                throw new \RuntimeException('Data pelanggan tidak ditemukan.');
            }
        }

        if ($paymentType === 'kredit') {
            if (!$customer || $customer['code'] === 'CUS-00') {
                throw new \RuntimeException('Penjualan kredit wajib memilih pelanggan terdaftar (bukan Pelanggan Umum).');
            }
        }

        $db->transBegin();

        try {
            $invoiceNo = trim((string) ($payload['invoice_no'] ?? ''));
            if ($invoiceNo === '') {
                $invoiceNo = NumberGeneratorService::generate('sales', 'invoice_no', 'INV', $dateOnly);
            }

            $preparedItems = [];
            $subtotal      = 0.0;

            foreach ($items as $row) {
                $productId    = (int) ($row['product_id'] ?? 0);
                $unitId       = (int) ($row['unit_id'] ?? 0);
                $qty          = (float) ($row['qty'] ?? 0);
                $itemDiscount = max(0.0, (float) ($row['discount_amount'] ?? 0));

                if ($productId <= 0 || $unitId <= 0 || $qty <= 0) {
                    throw new \RuntimeException('Data item penjualan tidak valid (barang, satuan, dan qty > 0 wajib diisi).');
                }

                $resolved     = $this->inventoryService->resolveConversion($productId, $unitId);
                $factor       = $resolved['conversion_factor'];
                $baseQty      = round($qty * $factor, 4);

                // Cek harga bertingkat (grosir) berdasarkan base_qty jika harga tidak di-override manual
                $tierPrice = null;
                if ($db->tableExists('product_price_tiers')) {
                    $tier = $db->table('product_price_tiers')
                        ->where('product_id', $productId)
                        ->where('min_qty <=', $baseQty)
                        ->orderBy('min_qty', 'DESC')
                        ->get()->getRowArray();
                    if ($tier) {
                        $tierPrice = round((float) $tier['price'] * $factor, 2);
                    }
                }

                $unitPrice    = isset($row['unit_price']) && $row['unit_price'] !== ''
                    ? (float) $row['unit_price']
                    : ($tierPrice ?? $resolved['sell_price']);
                $itemSubtotal = round(max(0.0, ($qty * $unitPrice) - $itemDiscount), 2);

                $preparedItems[] = [
                    'product_id'        => $productId,
                    'unit_id'           => $unitId,
                    'qty'               => round($qty, 4),
                    'conversion_factor' => $factor,
                    'base_qty'          => $baseQty,
                    'unit_price'        => round($unitPrice, 2),
                    'discount_amount'   => round($itemDiscount, 2),
                    'subtotal'          => $itemSubtotal,
                ];
                $subtotal = round($subtotal + $itemSubtotal, 2);
            }

            $discountAmount = min($subtotal, max(0.0, (float) ($payload['discount_amount'] ?? 0)));
            $totalAmount    = round($subtotal - $discountAmount, 2);

            // Hitung pembayaran (single atau split payment)
            $normalizedPayments = [];
            if (!empty($paymentsInput)) {
                $paidAmount = 0.0;
                foreach ($paymentsInput as $pRow) {
                    $amt = max(0.0, (float) ($pRow['amount'] ?? 0));
                    if ($amt <= 0) {
                        continue;
                    }
                    $accId = !empty($pRow['cash_account_id']) ? (int) $pRow['cash_account_id'] : null;
                    $label = trim((string) ($pRow['method_label'] ?? 'Tunai'));
                    $refNo = trim((string) ($pRow['reference_no'] ?? '')) ?: null;
                    $normalizedPayments[] = [
                        'cash_account_id' => $accId,
                        'method_label'    => $label,
                        'amount'          => round($amt, 2),
                        'reference_no'    => $refNo,
                    ];
                    $paidAmount = round($paidAmount + $amt, 2);
                }
                if (count($normalizedPayments) > 1) {
                    $paymentMethod = 'split';
                } elseif (count($normalizedPayments) === 1) {
                    $paymentMethod = strtolower($normalizedPayments[0]['method_label']);
                }
            } else {
                $paidAmount = max(0.0, (float) ($payload['paid_amount'] ?? 0));
            }

            if ($paymentType === 'tunai') {
                if ($paidAmount + 0.001 < $totalAmount) {
                    throw new \RuntimeException('Nominal pembayaran tunai kurang dari total belanja.');
                }
                $changeAmount        = round(max(0.0, $paidAmount - $totalAmount), 2);
                $cashReceived        = $totalAmount;
                $receivableRemaining = 0.00;
                $dueDate             = null;
            } else {
                $changeAmount        = 0.00;
                $cashReceived        = min($paidAmount, $totalAmount);
                $receivableRemaining = round($totalAmount - $cashReceived, 2);

                $creditLimit = (float) $customer['credit_limit'];
                if ($creditLimit > 0 && $receivableRemaining > 0) {
                    $existingRec = (float) ($db->table('receivables')
                        ->selectSum('remaining_amount')
                        ->where('customer_id', $customerId)
                        ->whereIn('status', ['unpaid', 'partial'])
                        ->get()->getRowArray()['remaining_amount'] ?? 0);

                    if ($existingRec + $receivableRemaining > $creditLimit + 0.001) {
                        throw new \RuntimeException(
                            "Transaksi kredit ditolak: total piutang pelanggan akan melampaui limit kredit (Rp " . number_format($creditLimit, 0, ',', '.') . ")."
                        );
                    }
                }
            }

            $activeShiftId = null;
            if ($db->tableExists('cashier_shifts')) {
                $openShift = $db->table('cashier_shifts')
                    ->where('user_id', $userId)
                    ->where('status', 'open')
                    ->orderBy('id', 'DESC')
                    ->get()->getRowArray();
                if ($openShift) {
                    $activeShiftId = (int) $openShift['id'];
                }
            }

            $now = date('Y-m-d H:i:s');
            $saleInsert = [
                'invoice_no'      => $invoiceNo,
                'customer_id'     => $customerId,
                'user_id'         => $userId,
                'shift_id'        => $activeShiftId,
                'sale_date'       => $saleDate,
                'payment_type'    => $paymentType,
                'payment_method'  => $paymentMethod,
                'due_date'        => $dueDate,
                'subtotal'        => $subtotal,
                'discount_amount' => round($discountAmount, 2),
                'total_amount'    => $totalAmount,
                'paid_amount'     => round($paidAmount, 2),
                'change_amount'   => $changeAmount,
                'total_cogs'      => 0.00,
                'status'          => 'posted',
                'notes'           => $notes,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
            $db->table('sales')->insert($saleInsert);
            $saleId = (int) $db->insertID();

            $totalCogs = 0.0;
            foreach ($preparedItems as $item) {
                $out = $this->inventoryService->stockOut(
                    $item['product_id'],
                    $item['base_qty'],
                    'sale',
                    'sales',
                    $saleId,
                    $invoiceNo,
                    $saleDate,
                    $userId,
                    "Penjualan {$invoiceNo}"
                );

                $db->table('sale_items')->insert([
                    'sale_id'             => $saleId,
                    'product_id'          => $item['product_id'],
                    'unit_id'             => $item['unit_id'],
                    'qty'                 => $item['qty'],
                    'conversion_factor'   => $item['conversion_factor'],
                    'base_qty'            => $item['base_qty'],
                    'unit_price'          => $item['unit_price'],
                    'discount_amount'     => $item['discount_amount'],
                    'subtotal'            => $item['subtotal'],
                    'historical_avg_cost' => $out['unit_cost'],
                    'cogs_total'          => $out['cogs_total'],
                    'returned_base_qty'   => 0.0000,
                    'created_at'          => $now,
                ]);

                $totalCogs = round($totalCogs + $out['cogs_total'], 2);
            }

            $db->table('sales')->where('id', $saleId)->update([
                'total_cogs' => $totalCogs,
                'updated_at' => $now,
            ]);

            if ($cashReceived > 0) {
                $defaultAccId = null;
                $defAcc = $db->table('cash_accounts')->where('is_default', 1)->get()->getRowArray();
                $defaultAccId = $defAcc ? (int) $defAcc['id'] : null;

                if (!empty($normalizedPayments)) {
                    $remainingToRecord = $cashReceived;
                    foreach ($normalizedPayments as $np) {
                        $db->table('sale_payments')->insert([
                            'sale_id'         => $saleId,
                            'cash_account_id' => $np['cash_account_id'] ?? $defaultAccId,
                            'method_label'    => $np['method_label'],
                            'amount'          => $np['amount'],
                            'reference_no'    => $np['reference_no'],
                            'created_at'      => $now,
                        ]);

                        if ($remainingToRecord > 0) {
                            $inAmount = min($np['amount'], $remainingToRecord);
                            $remainingToRecord = round($remainingToRecord - $inAmount, 2);
                            $entryNo = NumberGeneratorService::generate('cash_entries', 'entry_no', 'KAS', $dateOnly);
                            $db->table('cash_entries')->insert([
                                'entry_no'        => $entryNo,
                                'entry_date'      => $dateOnly,
                                'entry_type'      => 'in',
                                'category'        => 'sale',
                                'cash_account_id' => $np['cash_account_id'] ?? $defaultAccId,
                                'amount'          => round($inAmount, 2),
                                'reference_table' => 'sales',
                                'reference_id'    => $saleId,
                                'description'     => "Penerimaan {$np['method_label']} penjualan {$invoiceNo}",
                                'user_id'         => $userId,
                                'created_at'      => $now,
                            ]);
                        }
                    }
                } else {
                    $entryNo = NumberGeneratorService::generate('cash_entries', 'entry_no', 'KAS', $dateOnly);
                    $db->table('cash_entries')->insert([
                        'entry_no'        => $entryNo,
                        'entry_date'      => $dateOnly,
                        'entry_type'      => 'in',
                        'category'        => 'sale',
                        'cash_account_id' => !empty($payload['cash_account_id']) ? (int) $payload['cash_account_id'] : $defaultAccId,
                        'amount'          => round($cashReceived, 2),
                        'reference_table' => 'sales',
                        'reference_id'    => $saleId,
                        'description'     => "Penerimaan kas penjualan {$invoiceNo}",
                        'user_id'         => $userId,
                        'created_at'      => $now,
                    ]);
                }
            }

            if ($paymentType === 'kredit' && $receivableRemaining > 0) {
                $db->table('receivables')->insert([
                    'sale_id'          => $saleId,
                    'customer_id'      => $customerId,
                    'total_amount'     => $totalAmount,
                    'paid_amount'      => round($cashReceived, 2),
                    'remaining_amount' => $receivableRemaining,
                    'due_date'         => $dueDate,
                    'status'           => $cashReceived > 0 ? 'partial' : 'unpaid',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Terjadi kesalahan basis data saat menyimpan penjualan.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        AuditLogModel::record(
            'sales',
            'sale_created',
            "Mengesahkan penjualan {$invoiceNo} senilai " . number_format($totalAmount, 2, '.', ''),
            'sales',
            $saleId,
            null,
            ['invoice_no' => $invoiceNo, 'total_amount' => $totalAmount, 'total_cogs' => $totalCogs, 'payment_type' => $paymentType]
        );

        return $saleId;
    }
}
