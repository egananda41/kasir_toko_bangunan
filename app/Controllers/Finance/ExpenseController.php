<?php

namespace App\Controllers\Finance;

use App\Controllers\BaseController;
use App\Services\FinanceService;

class ExpenseController extends BaseController
{
    public function index()
    {
        $db         = db_connect();
        $startDate  = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate    = $this->request->getGet('end_date') ?: date('Y-m-t');
        $categoryId = (int) $this->request->getGet('expense_category_id');

        $builder = $db->table('expenses e')
            ->select('e.*, ec.name AS category_name, u.full_name AS user_name')
            ->join('expense_categories ec', 'ec.id = e.expense_category_id')
            ->join('users u', 'u.id = e.user_id')
            ->where('e.expense_date >=', $startDate)
            ->where('e.expense_date <=', $endDate);

        if ($categoryId > 0) {
            $builder->where('e.expense_category_id', $categoryId);
        }

        $expenses   = $builder->orderBy('e.expense_date', 'DESC')->orderBy('e.id', 'DESC')->get()->getResultArray();
        $categories = $db->table('expense_categories')->orderBy('code', 'ASC')->get()->getResultArray();

        $totalExpense = array_reduce($expenses, static fn($c, $r) => $c + (float) $r['amount'], 0.0);

        return view('finance/expenses/index', [
            'title'        => 'Biaya Operasional',
            'expenses'     => $expenses,
            'categories'   => $categories,
            'startDate'    => $startDate,
            'endDate'      => $endDate,
            'categoryId'   => $categoryId,
            'totalExpense' => $totalExpense,
        ]);
    }

    public function store()
    {
        try {
            $service = new FinanceService();
            $service->createExpense([
                'expense_date'        => $this->request->getPost('expense_date'),
                'expense_category_id' => $this->request->getPost('expense_category_id'),
                'amount'              => $this->request->getPost('amount'),
                'payment_status'      => $this->request->getPost('payment_status'),
                'description'         => $this->request->getPost('description'),
            ], (int) session()->get('user_id'));

            return redirect()->to('/keuangan/biaya')->with('success', 'Biaya operasional berhasil dicatat.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
