<?php

namespace App\Services;

use App\Models\AuditLogModel;

class PeriodService
{
    public function assertDateOpen(string $date): void
    {
        $cleanDate = substr(trim($date), 0, 10);
        if ($cleanDate === '') {
            throw new \RuntimeException('Tanggal transaksi tidak valid.');
        }

        $closed = db_connect()->table('accounting_periods')
            ->where('status', 'closed')
            ->where('start_date <=', $cleanDate)
            ->where('end_date >=', $cleanDate)
            ->get()
            ->getRowArray();

        if ($closed) {
            throw new \RuntimeException("Transaksi ditolak: periode akuntansi untuk tanggal {$cleanDate} sudah ditutup.");
        }
    }

    public function closePeriod(int $periodId, int $userId): void
    {
        $db     = db_connect();
        $period = $db->table('accounting_periods')->where('id', $periodId)->get()->getRowArray();

        if (!$period) {
            throw new \RuntimeException('Periode akuntansi tidak ditemukan.');
        }

        if ($period['status'] === 'closed') {
            throw new \RuntimeException('Periode akuntansi sudah berstatus ditutup.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('accounting_periods')->where('id', $periodId)->update([
            'status'     => 'closed',
            'closed_by'  => $userId,
            'closed_at'  => $now,
            'updated_at' => $now,
        ]);

        AuditLogModel::record(
            'finance',
            'period_closed',
            sprintf('Menutup periode akuntansi %04d-%02d', $period['period_year'], $period['period_month']),
            'accounting_periods',
            $periodId,
            ['status' => 'open'],
            ['status' => 'closed', 'closed_by' => $userId, 'closed_at' => $now]
        );
    }
}
