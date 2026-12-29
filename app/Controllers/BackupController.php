<?php

namespace App\Controllers;

use App\Models\AuditLogModel;

class BackupController extends BaseController
{
    public function index()
    {
        $db     = db_connect();
        $tables = $db->listTables();
        $stats  = [];

        foreach ($tables as $t) {
            $stats[] = [
                'name' => $t,
                'rows' => $db->table($t)->countAllResults(),
            ];
        }

        return view('admin/backup', [
            'title'  => 'Backup Database',
            'tables' => $stats,
        ]);
    }

    public function download()
    {
        $db     = db_connect();
        $tables = $db->listTables();

        $sql  = "-- UD Sumber Rejeki Database Backup\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $createRow = $db->query("SHOW CREATE TABLE `{$table}`")->getRowArray();
            $createSql = $createRow['Create Table'] ?? '';
            if ($createSql !== '') {
                $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
                $sql .= $createSql . ";\n\n";
            }

            $rows = $db->table($table)->get()->getResultArray();
            foreach ($rows as $row) {
                $cols = array_map(static fn($c) => "`{$c}`", array_keys($row));
                $vals = array_map(static function ($v) use ($db) {
                    return $v === null ? 'NULL' : $db->escape($v);
                }, array_values($row));

                $sql .= "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
            }
            if (!empty($rows)) {
                $sql .= "\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        AuditLogModel::record('admin', 'database_backup', 'Mengunduh backup database (.sql)');

        $filename = 'backup_kasir_' . date('Ymd_His') . '.sql';

        return $this->response
            ->setHeader('Content-Type', 'application/sql')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($sql);
    }
}
