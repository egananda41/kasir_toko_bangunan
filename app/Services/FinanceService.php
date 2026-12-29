<?php

namespace App\Services;

use App\Models\AuditLogModel;

class FinanceService
{
    private PeriodService $periodService;

    public function __construct()
    {
        $this->periodService = new PeriodService();
    }

    public function createCashEntry(array $payload, int $userId): int
    {
        $entryDate   = trim((string) ($payload['entry_date'] ?? date('Y-m-d')));
        $category    = trim((string) ($payload['category'] ?? ''));
        $entryType   = ($payload['entry_type'] ?? 'in') === 'out' ? 'out' : 'in';
        $amount      = round((float) ($payload['amount'] ?? 0), 2);
        $description = trim((string) ($payload['description'] ?? ''));

        $this->periodService->assertDateOpen($entryDate);

        if (!in_array($category, ['capital', 'prive', 'adjustment'], true)) {
            throw new \RuntimeException('Kategori entri kas manual tidak valid.');
        }

        if ($amount <= 0) {
            throw new \RuntimeException('Nominal kas harus lebih besar dari 0.');
        }

        if ($category === 'capital') {
            $entryType = 'in';
        } elseif ($category === 'prive') {
            $entryType = 'out';
        }

        $db      = db_connect();
        $entryNo = NumberGeneratorService::generate('cash_entries', 'entry_no', 'KAS', $entryDate);
        $now     = date('Y-m-d H:i:s');

        $row = [
            'entry_no'        => $entryNo,
            'entry_date'      => $entryDate,
            'entry_type'      => $entryType,
            'category'        => $category,
            'amount'          => $amount,
            'reference_table' => null,
            'reference_id'    => null,
            'description'     => $description ?: null,
            'user_id'         => $userId,
            'created_at'      => $now,
        ];
        if ($db->fieldExists('cash_account_id', 'cash_entries')) {
            $accId = !empty($payload['cash_account_id']) ? (int) $payload['cash_account_id'] : null;
            if (!$accId && $db->tableExists('cash_accounts')) {
                $def = $db->table('cash_accounts')->where('is_default', 1)->get()->getRowArray();
                $accId = $def ? (int) $def['id'] : null;
            }
            $row['cash_account_id'] = $accId;
        }
        $db->table('cash_entries')->insert($row);
        $entryId = (int) $db->insertID();

        AuditLogModel::record(
            'finance',
            'cash_entry_created',
            "Mencatat kas manual {$entryNo} ({$category}) sebesar " . number_format($amount, 2, '.', ''),
            'cash_entries',
            $entryId
        );

        return $entryId;
    }

    public function createExpense(array $payload, int $userId): int
    {
        $expenseDate   = trim((string) ($payload['expense_date'] ?? date('Y-m-d')));
        $categoryId    = (int) ($payload['expense_category_id'] ?? 0);
        $amount        = round((float) ($payload['amount'] ?? 0), 2);
        $paymentStatus = ($payload['payment_status'] ?? 'paid') === 'unpaid' ? 'unpaid' : 'paid';
        $description   = trim((string) ($payload['description'] ?? ''));

        $this->periodService->assertDateOpen($expenseDate);

        if ($categoryId <= 0 || $amount <= 0) {
            throw new \RuntimeException('Kategori biaya dan nominal (> 0) wajib diisi.');
        }

        $db  = db_connect();
        $cat = $db->table('expense_categories')->where('id', $categoryId)->get()->getRowArray();
        if (!$cat) {
            throw new \RuntimeException('Kategori biaya tidak ditemukan.');
        }

        $db->transBegin();

        try {
            $expenseNo = NumberGeneratorService::generate('expenses', 'expense_no', 'EXP', $expenseDate);
            $now       = date('Y-m-d H:i:s');

            $db->table('expenses')->insert([
                'expense_no'          => $expenseNo,
                'expense_category_id' => $categoryId,
                'expense_date'        => $expenseDate,
                'amount'              => $amount,
                'payment_status'      => $paymentStatus,
                'description'         => $description ?: null,
                'user_id'             => $userId,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
            $expenseId = (int) $db->insertID();

            if ($paymentStatus === 'paid') {
                $entryNo = NumberGeneratorService::generate('cash_entries', 'entry_no', 'KAS', $expenseDate);
                $db->table('cash_entries')->insert([
                    'entry_no'        => $entryNo,
                    'entry_date'      => $expenseDate,
                    'entry_type'      => 'out',
                    'category'        => 'expense',
                    'amount'          => $amount,
                    'reference_table' => 'expenses',
                    'reference_id'    => $expenseId,
                    'description'     => "Biaya {$cat['name']}: {$expenseNo}",
                    'user_id'         => $userId,
                    'created_at'      => $now,
                ]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Terjadi kesalahan basis data saat menyimpan biaya operasional.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        AuditLogModel::record(
            'finance',
            'expense_created',
            "Mencatat biaya operasional {$expenseNo} ({$cat['name']}) sebesar " . number_format($amount, 2, '.', ''),
            'expenses',
            $expenseId
        );

        return $expenseId;
    }
}
