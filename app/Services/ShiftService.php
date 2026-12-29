<?php

namespace App\Services;

use App\Models\AuditLogModel;

class ShiftService
{
    public function getActiveShift(int $userId): ?array
    {
        return db_connect()->table('cashier_shifts')
            ->where('user_id', $userId)
            ->where('status', 'open')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray() ?: null;
    }

    public function openShift(int $userId, float $openingCash, ?string $notes = null): int
    {
        if ($openingCash < 0) {
            throw new \RuntimeException('Modal awal kasir tidak boleh bernilai negatif.');
        }

        if ($this->getActiveShift($userId)) {
            throw new \RuntimeException('Anda masih memiliki shift kasir yang aktif.');
        }

        $now     = date('Y-m-d H:i:s');
        $shiftNo = NumberGeneratorService::generate('cashier_shifts', 'shift_no', 'SHF', date('Y-m-d'));

        $db = db_connect();
        $db->table('cashier_shifts')->insert([
            'shift_no'      => $shiftNo,
            'user_id'       => $userId,
            'opened_at'     => $now,
            'opening_cash'  => round($openingCash, 2),
            'expected_cash' => round($openingCash, 2),
            'status'        => 'open',
            'notes'         => trim((string) $notes) ?: null,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $shiftId = (int) $db->insertID();

        AuditLogModel::record('pos', 'shift_opened', "Membuka shift {$shiftNo} dengan modal awal Rp " . number_format($openingCash, 0, ',', '.'), 'cashier_shifts', $shiftId);

        return $shiftId;
    }

    public function computeShiftSummary(int $shiftId): array
    {
        $db    = db_connect();
        $shift = $db->table('cashier_shifts')->where('id', $shiftId)->get()->getRowArray();
        if (!$shift) {
            throw new \RuntimeException('Data shift tidak ditemukan.');
        }

        $sales = $db->table('sales')
            ->where('shift_id', $shiftId)
            ->where('status', 'posted')
            ->get()->getResultArray();

        $totalSales   = 0.0;
        $cashInDrawer = 0.0;
        $nonCashSales = 0.0;
        $creditSales  = 0.0;

        $cashAccountIds = [];
        if ($db->tableExists('cash_accounts')) {
            foreach ($db->table('cash_accounts')->where('account_type', 'cash')->get()->getResultArray() as $acc) {
                $cashAccountIds[] = (int) $acc['id'];
            }
        }

        foreach ($sales as $s) {
            $totalSales += (float) $s['total_amount'];
            if ($s['payment_type'] === 'kredit') {
                $creditSales += (float) $s['total_amount'];
            }
            $saleCashReceived = min((float) $s['total_amount'], (float) $s['paid_amount']);
            if ($db->tableExists('sale_payments')) {
                $spRows = $db->table('sale_payments')->where('sale_id', $s['id'])->get()->getResultArray();
                if (!empty($spRows)) {
                    $rem = $saleCashReceived;
                    foreach ($spRows as $sp) {
                        $used = min((float) $sp['amount'], $rem);
                        $rem  = max(0.0, $rem - $used);
                        if (in_array((int) $sp['cash_account_id'], $cashAccountIds, true)) {
                            $cashInDrawer += $used;
                        } else {
                            $nonCashSales += $used;
                        }
                    }
                    continue;
                }
            }
            if (($s['payment_method'] ?? 'tunai') === 'tunai') {
                $cashInDrawer += $saleCashReceived;
            } else {
                $nonCashSales += $saleCashReceived;
            }
        }

        $expectedCash = round((float) $shift['opening_cash'] + $cashInDrawer, 2);

        return [
            'shift'          => $shift,
            'tx_count'       => count($sales),
            'total_sales'    => round($totalSales, 2),
            'cash_in_drawer' => round($cashInDrawer, 2),
            'non_cash_sales' => round($nonCashSales, 2),
            'credit_sales'   => round($creditSales, 2),
            'expected_cash'  => $expectedCash,
        ];
    }

    public function closeShift(int $shiftId, int $userId, float $actualCash, ?string $notes = null): array
    {
        $db      = db_connect();
        $summary = $this->computeShiftSummary($shiftId);
        $shift   = $summary['shift'];

        if ((int) $shift['user_id'] !== $userId && !has_role('pemilik')) {
            throw new \RuntimeException('Anda tidak berhak menutup shift kasir milik pengguna lain.');
        }
        if ($shift['status'] !== 'open') {
            throw new \RuntimeException('Shift ini sudah ditutup sebelumnya.');
        }

        $expected = $summary['expected_cash'];
        $diff     = round($actualCash - $expected, 2);
        $now      = date('Y-m-d H:i:s');

        $combinedNotes = trim((string) $shift['notes']);
        if (trim((string) $notes) !== '') {
            $combinedNotes = ($combinedNotes !== '' ? $combinedNotes . ' | ' : '') . trim((string) $notes);
        }

        $db->table('cashier_shifts')->where('id', $shiftId)->update([
            'closed_at'     => $now,
            'expected_cash' => $expected,
            'actual_cash'   => round($actualCash, 2),
            'diff_amount'   => $diff,
            'status'        => 'closed',
            'notes'         => $combinedNotes ?: null,
            'updated_at'    => $now,
        ]);

        AuditLogModel::record('pos', 'shift_closed', "Menutup shift {$shift['shift_no']} (Selisih: Rp " . number_format($diff, 0, ',', '.') . ")", 'cashier_shifts', $shiftId);

        return $this->computeShiftSummary($shiftId);
    }
}
