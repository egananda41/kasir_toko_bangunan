<?php

namespace App\Services;

use App\Models\AuditLogModel;

class PaymentService
{
    private PeriodService $periodService;

    public function __construct()
    {
        $this->periodService = new PeriodService();
    }

    public function payReceivable(int $receivableId, array $payload, int $userId): int
    {
        $paymentDate   = trim((string) ($payload['payment_date'] ?? date('Y-m-d')));
        $amount        = round((float) ($payload['amount'] ?? 0), 2);
        $paymentMethod = ($payload['payment_method'] ?? 'tunai') === 'transfer' ? 'transfer' : 'tunai';
        $notes         = trim((string) ($payload['notes'] ?? '')) ?: null;

        $this->periodService->assertDateOpen($paymentDate);

        if ($amount <= 0) {
            throw new \RuntimeException('Nominal pembayaran harus lebih besar dari 0.');
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $lock = $db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
            $rec  = $db->query('SELECT * FROM receivables WHERE id = ?' . $lock, [$receivableId])->getRowArray();
            if (!$rec) {
                throw new \RuntimeException('Data piutang tidak ditemukan.');
            }

            if (!in_array($rec['status'], ['unpaid', 'partial'], true)) {
                throw new \RuntimeException('Piutang ini sudah lunas atau dibatalkan.');
            }

            $remaining = (float) $rec['remaining_amount'];
            if ($amount > $remaining + 0.001) {
                throw new \RuntimeException('Nominal pembayaran melebihi sisa piutang.');
            }

            $paymentNo = NumberGeneratorService::generate('payments', 'payment_no', 'PAY', $paymentDate);
            $now       = date('Y-m-d H:i:s');

            $db->table('payments')->insert([
                'payment_no'     => $paymentNo,
                'payment_for'    => 'receivable',
                'reference_id'   => $receivableId,
                'payment_date'   => $paymentDate,
                'amount'         => $amount,
                'payment_method' => $paymentMethod,
                'user_id'        => $userId,
                'notes'          => $notes,
                'created_at'     => $now,
            ]);
            $paymentId = (int) $db->insertID();

            $newPaid      = round((float) $rec['paid_amount'] + $amount, 2);
            $newRemaining = max(0.0, round($remaining - $amount, 2));
            $newStatus    = $newRemaining <= 0 ? 'paid' : 'partial';

            $db->table('receivables')->where('id', $receivableId)->update([
                'paid_amount'      => $newPaid,
                'remaining_amount' => $newRemaining,
                'status'           => $newStatus,
                'updated_at'       => $now,
            ]);

            $entryNo = NumberGeneratorService::generate('cash_entries', 'entry_no', 'KAS', $paymentDate);
            $db->table('cash_entries')->insert([
                'entry_no'        => $entryNo,
                'entry_date'      => $paymentDate,
                'entry_type'      => 'in',
                'category'        => 'receivable_payment',
                'amount'          => $amount,
                'reference_table' => 'payments',
                'reference_id'    => $paymentId,
                'description'     => "Pelunasan piutang {$paymentNo}",
                'user_id'         => $userId,
                'created_at'      => $now,
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Terjadi kesalahan basis data saat menyimpan pelunasan piutang.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        AuditLogModel::record(
            'receivables',
            'receivable_paid',
            "Menerima pelunasan piutang {$paymentNo} sebesar " . number_format($amount, 2, '.', ''),
            'payments',
            $paymentId
        );

        return $paymentId;
    }

    public function payPayable(int $payableId, array $payload, int $userId): int
    {
        $paymentDate   = trim((string) ($payload['payment_date'] ?? date('Y-m-d')));
        $amount        = round((float) ($payload['amount'] ?? 0), 2);
        $paymentMethod = ($payload['payment_method'] ?? 'tunai') === 'transfer' ? 'transfer' : 'tunai';
        $notes         = trim((string) ($payload['notes'] ?? '')) ?: null;

        $this->periodService->assertDateOpen($paymentDate);

        if ($amount <= 0) {
            throw new \RuntimeException('Nominal pembayaran harus lebih besar dari 0.');
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $lock = $db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
            $pay  = $db->query('SELECT * FROM payables WHERE id = ?' . $lock, [$payableId])->getRowArray();
            if (!$pay) {
                throw new \RuntimeException('Data utang tidak ditemukan.');
            }

            if (!in_array($pay['status'], ['unpaid', 'partial'], true)) {
                throw new \RuntimeException('Utang ini sudah lunas atau dibatalkan.');
            }

            $remaining = (float) $pay['remaining_amount'];
            if ($amount > $remaining + 0.001) {
                throw new \RuntimeException('Nominal pembayaran melebihi sisa utang.');
            }

            $paymentNo = NumberGeneratorService::generate('payments', 'payment_no', 'PAY', $paymentDate);
            $now       = date('Y-m-d H:i:s');

            $db->table('payments')->insert([
                'payment_no'     => $paymentNo,
                'payment_for'    => 'payable',
                'reference_id'   => $payableId,
                'payment_date'   => $paymentDate,
                'amount'         => $amount,
                'payment_method' => $paymentMethod,
                'user_id'        => $userId,
                'notes'          => $notes,
                'created_at'     => $now,
            ]);
            $paymentId = (int) $db->insertID();

            $newPaid      = round((float) $pay['paid_amount'] + $amount, 2);
            $newRemaining = max(0.0, round($remaining - $amount, 2));
            $newStatus    = $newRemaining <= 0 ? 'paid' : 'partial';

            $db->table('payables')->where('id', $payableId)->update([
                'paid_amount'      => $newPaid,
                'remaining_amount' => $newRemaining,
                'status'           => $newStatus,
                'updated_at'       => $now,
            ]);

            $entryNo = NumberGeneratorService::generate('cash_entries', 'entry_no', 'KAS', $paymentDate);
            $db->table('cash_entries')->insert([
                'entry_no'        => $entryNo,
                'entry_date'      => $paymentDate,
                'entry_type'      => 'out',
                'category'        => 'payable_payment',
                'amount'          => $amount,
                'reference_table' => 'payments',
                'reference_id'    => $paymentId,
                'description'     => "Pembayaran utang pemasok {$paymentNo}",
                'user_id'         => $userId,
                'created_at'      => $now,
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Terjadi kesalahan basis data saat menyimpan pembayaran utang.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        AuditLogModel::record(
            'payables',
            'payable_paid',
            "Membayar utang pemasok {$paymentNo} sebesar " . number_format($amount, 2, '.', ''),
            'payments',
            $paymentId
        );

        return $paymentId;
    }
}
