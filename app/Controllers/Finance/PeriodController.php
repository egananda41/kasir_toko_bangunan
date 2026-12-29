<?php

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\PeriodService;

class PeriodController extends BaseController
{
    public function index()
    {
        $periods = db_connect()->table('accounting_periods ap')
            ->select('ap.*, u.full_name AS closed_by_name')
            ->join('users u', 'u.id = ap.closed_by', 'left')
            ->orderBy('ap.period_year', 'DESC')
            ->orderBy('ap.period_month', 'DESC')
            ->get()->getResultArray();

        return view('finance/periods/index', [
            'title'   => 'Periode Akuntansi',
            'periods' => $periods,
        ]);
    }

    public function close(int $id)
    {
        try {
            $service = new PeriodService();
            $service->closePeriod($id, (int) session()->get('user_id'));

            return redirect()->to('/keuangan/periode')->with('success', 'Periode akuntansi berhasil ditutup dan dikunci.');
        } catch (\Throwable $e) {
            return redirect()->to('/keuangan/periode')->with('error', $e->getMessage());
        }
    }
}
