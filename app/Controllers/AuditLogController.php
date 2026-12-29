<?php

namespace App\Controllers;

class AuditLogController extends BaseController
{
    public function index()
    {
        $db        = db_connect();
        $module    = trim((string) $this->request->getGet('module'));
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-t');

        $builder = $db->table('audit_logs al')
            ->select('al.*, u.username, u.full_name')
            ->join('users u', 'u.id = al.user_id', 'left')
            ->where('DATE(al.created_at) >=', $startDate)
            ->where('DATE(al.created_at) <=', $endDate);

        if ($module !== '') {
            $builder->where('al.module', $module);
        }

        $logs    = $builder->orderBy('al.created_at', 'DESC')->orderBy('al.id', 'DESC')->limit(200)->get()->getResultArray();
        $modules = $db->table('audit_logs')->select('module')->distinct()->orderBy('module', 'ASC')->get()->getResultArray();

        return view('audit/index', [
            'title'     => 'Audit Log Aktivitas',
            'logs'      => $logs,
            'modules'   => $modules,
            'module'    => $module,
            'startDate' => $startDate,
            'endDate'   => $endDate,
        ]);
    }
}
