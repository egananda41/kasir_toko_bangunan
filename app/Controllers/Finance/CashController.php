<?php

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\FinanceService;

class CashController extends BaseController
{
    public function index()
    {
        $db            = db_connect();
        $startDate     = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate       = $this->request->getGet('end_date') ?: date('Y-m-t');
        $category      = trim((string) $this->request->getGet('category'));
        $cashAccountId = (int) $this->request->getGet('cash_account_id');

        $hasCashAcc = $db->tableExists('cash_accounts') && $db->fieldExists('cash_account_id', 'cash_entries');

        $builder = $db->table('cash_entries ce')
            ->select($hasCashAcc ? 'ce.*, u.full_name AS user_name, ca.name AS account_name' : 'ce.*, u.full_name AS user_name')
            ->join('users u', 'u.id = ce.user_id');

        if ($hasCashAcc) {
            $builder->join('cash_accounts ca', 'ca.id = ce.cash_account_id', 'left');
        }

        $builder->where('ce.entry_date >=', $startDate)
            ->where('ce.entry_date <=', $endDate);

        if ($category !== '') {
            $builder->where('ce.category', $category);
        }
        if ($hasCashAcc && $cashAccountId > 0) {
            $builder->where('ce.cash_account_id', $cashAccountId);
        }

        $entries = $builder->orderBy('ce.entry_date', 'DESC')->orderBy('ce.id', 'DESC')->get()->getResultArray();

        $totalIn  = 0.0;
        $totalOut = 0.0;
        foreach ($entries as $row) {
            if ($row['entry_type'] === 'in') {
                $totalIn += (float) $row['amount'];
            } else {
                $totalOut += (float) $row['amount'];
            }
        }

        $accounts = [];
        if ($hasCashAcc) {
            $accounts = $db->table('cash_accounts')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getResultArray();
            $accSums  = $db->query("SELECT cash_account_id, SUM(CASE WHEN entry_type = 'in' THEN amount ELSE -amount END) AS net_balance FROM cash_entries GROUP BY cash_account_id")->getResultArray();
            $sumMap   = [];
            foreach ($accSums as $as) {
                $sumMap[(int) ($as['cash_account_id'] ?? 0)] = (float) $as['net_balance'];
            }
            foreach ($accounts as &$acc) {
                $acc['balance'] = $sumMap[(int) $acc['id']] ?? 0.0;
            }
            unset($acc);
        }

        return view('finance/cash/index', [
            'title'         => 'Buku Kas',
            'entries'       => $entries,
            'startDate'     => $startDate,
            'endDate'       => $endDate,
            'category'      => $category,
            'cashAccountId' => $cashAccountId,
            'accounts'      => $accounts,
            'totalIn'       => $totalIn,
            'totalOut'      => $totalOut,
            'balance'       => $totalIn - $totalOut,
        ]);
    }

    public function store()
    {
        try {
            $service = new FinanceService();
            $service->createCashEntry([
                'entry_date'      => $this->request->getPost('entry_date'),
                'category'        => $this->request->getPost('category'),
                'entry_type'      => $this->request->getPost('entry_type'),
                'cash_account_id' => $this->request->getPost('cash_account_id'),
                'amount'          => $this->request->getPost('amount'),
                'description'     => $this->request->getPost('description'),
            ], (int) session()->get('user_id'));

            return redirect()->to('/keuangan/kas')->with('success', 'Entri kas manual berhasil dicatat.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
