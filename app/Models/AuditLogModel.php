<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table            = 'audit_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'user_id',
        'module',
        'action',
        'reference_table',
        'reference_id',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'created_at',
    ];
    protected $useTimestamps    = false;

    public static function record(
        string $module,
        string $action,
        ?string $description = null,
        ?string $refTable = null,
        ?int $refId = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            $model   = new self();
            $session = session();
            $request = service('request');

            $model->insert([
                'user_id'         => $session->get('user_id') ?: null,
                'module'          => $module,
                'action'          => $action,
                'reference_table' => $refTable,
                'reference_id'    => $refId,
                'description'     => $description,
                'old_values'      => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                'new_values'      => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'      => $request->getIPAddress(),
                'created_at'      => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Failed to write audit log: ' . $e->getMessage());
        }
    }
}
