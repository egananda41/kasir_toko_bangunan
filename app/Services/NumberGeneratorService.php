<?php

namespace App\Services;

class NumberGeneratorService
{
    public static function generate(string $table, string $column, string $prefix, ?string $date = null): string
    {
        $db       = db_connect();
        $datePart = $date ? date('Ymd', strtotime($date)) : date('Ymd');
        $pattern  = strtoupper($prefix) . '-' . $datePart . '-';

        $row = $db->table($table)
            ->select($column)
            ->like($column, $pattern, 'after')
            ->orderBy($column, 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $nextSeq = 1;
        if ($row && !empty($row[$column])) {
            $parts   = explode('-', (string) $row[$column]);
            $lastNum = (int) end($parts);
            $nextSeq = $lastNum + 1;
        }

        return $pattern . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    public static function generateMasterCode(string $table, string $prefix, int $pad = 2): string
    {
        $db     = db_connect();
        $prefix = strtoupper($prefix);
        $rows   = $db->table($table)
            ->select('code')
            ->like('code', $prefix . '-', 'after')
            ->get()
            ->getResultArray();

        $maxNum = 0;
        foreach ($rows as $row) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d+)$/i', trim((string) $row['code']), $m)) {
                $num = (int) $m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        return $prefix . '-' . str_pad((string) ($maxNum + 1), $pad, '0', STR_PAD_LEFT);
    }

    public static function generateUnitCode(string $name): string
    {
        $db   = db_connect();
        $base = strtolower(preg_replace('/[^a-z0-9]+/i', '', $name));
        if ($base === '') {
            $base = 'sat';
        }
        $base = substr($base, 0, 12);
        $code = $base;
        $seq  = 2;
        while ($db->table('units')->where('code', $code)->get()->getRowArray()) {
            $code = substr($base, 0, 10) . $seq;
            $seq++;
        }

        return $code;
    }
}
