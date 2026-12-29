<?php

namespace App\Controllers;

class ReportController extends BaseController
{
    public function sales()
    {
        $db        = db_connect();
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-t');

        $sales = $db->table('sales s')
            ->select('s.*, c.name AS customer_name, u.full_name AS cashier_name')
            ->join('customers c', 'c.id = s.customer_id', 'left')
            ->join('users u', 'u.id = s.user_id')
            ->where('s.status', 'posted')
            ->where('DATE(s.sale_date) >=', $startDate)
            ->where('DATE(s.sale_date) <=', $endDate)
            ->orderBy('s.sale_date', 'ASC')
            ->get()->getResultArray();

        $grossSales = array_reduce($sales, static fn($c, $r) => $c + (float) $r['subtotal'], 0.0);
        $discounts  = array_reduce($sales, static fn($c, $r) => $c + (float) $r['discount_amount'], 0.0);
        $returns    = (float) ($db->table('returns')
            ->selectSum('total_amount')
            ->where('return_type', 'sale')
            ->where('status', 'approved')
            ->where('return_date >=', $startDate)
            ->where('return_date <=', $endDate)
            ->get()->getRowArray()['total_amount'] ?? 0);

        return view('reports/sales', [
            'title'      => 'Laporan Penjualan',
            'startDate'  => $startDate,
            'endDate'    => $endDate,
            'sales'      => $sales,
            'grossSales' => $grossSales,
            'discounts'  => $discounts,
            'returns'    => $returns,
            'netSales'   => $grossSales - $discounts - $returns,
        ]);
    }

    public function purchases()
    {
        $db        = db_connect();
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-t');

        $purchases = $db->table('purchases p')
            ->select('p.*, s.name AS supplier_name')
            ->join('suppliers s', 's.id = p.supplier_id')
            ->where('p.status', 'posted')
            ->where('p.purchase_date >=', $startDate)
            ->where('p.purchase_date <=', $endDate)
            ->orderBy('p.purchase_date', 'ASC')
            ->get()->getResultArray();

        $totalPurchases = array_reduce($purchases, static fn($c, $r) => $c + (float) $r['total_amount'], 0.0);

        return view('reports/purchases', [
            'title'          => 'Laporan Pembelian',
            'startDate'      => $startDate,
            'endDate'        => $endDate,
            'purchases'      => $purchases,
            'totalPurchases' => $totalPurchases,
        ]);
    }

    public function inventory()
    {
        $products = db_connect()->table('products p')
            ->select('p.*, c.name AS category_name, u.name AS unit_name')
            ->join('categories c', 'c.id = p.category_id')
            ->join('units u', 'u.id = p.base_unit_id')
            ->where('p.is_active', 1)
            ->orderBy('p.code', 'ASC')
            ->get()->getResultArray();

        $totalValue = array_reduce($products, static fn($c, $r) => $c + ((float) $r['stock_qty'] * (float) $r['avg_cost']), 0.0);

        return view('reports/inventory', [
            'title'      => 'Laporan Persediaan & Valuasi Stok',
            'products'   => $products,
            'totalValue' => $totalValue,
        ]);
    }

    public function debts()
    {
        $db = db_connect();

        $receivables = $db->table('receivables r')
            ->select('r.*, s.invoice_no, c.name AS customer_name')
            ->join('sales s', 's.id = r.sale_id')
            ->join('customers c', 'c.id = r.customer_id')
            ->whereIn('r.status', ['unpaid', 'partial'])
            ->orderBy('r.due_date', 'ASC')
            ->get()->getResultArray();

        $payables = $db->table('payables p')
            ->select('p.*, pr.purchase_no, s.name AS supplier_name')
            ->join('purchases pr', 'pr.id = p.purchase_id')
            ->join('suppliers s', 's.id = p.supplier_id')
            ->whereIn('p.status', ['unpaid', 'partial'])
            ->orderBy('p.due_date', 'ASC')
            ->get()->getResultArray();

        return view('reports/debts', [
            'title'            => 'Laporan Utang & Piutang',
            'receivables'      => $receivables,
            'payables'         => $payables,
            'totalReceivables' => array_reduce($receivables, static fn($c, $r) => $c + (float) $r['remaining_amount'], 0.0),
            'totalPayables'    => array_reduce($payables, static fn($c, $r) => $c + (float) $r['remaining_amount'], 0.0),
        ]);
    }

    public function cash()
    {
        $db        = db_connect();
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-t');

        $entries = $db->table('cash_entries')
            ->where('entry_date >=', $startDate)
            ->where('entry_date <=', $endDate)
            ->orderBy('entry_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $operational = [];
        $equity      = [];
        $opIn = $opOut = $eqIn = $eqOut = 0.0;

        foreach ($entries as $e) {
            if (in_array($e['category'], ['capital', 'prive'], true)) {
                $equity[] = $e;
                if ($e['entry_type'] === 'in') {
                    $eqIn += (float) $e['amount'];
                } else {
                    $eqOut += (float) $e['amount'];
                }
            } else {
                $operational[] = $e;
                if ($e['entry_type'] === 'in') {
                    $opIn += (float) $e['amount'];
                } else {
                    $opOut += (float) $e['amount'];
                }
            }
        }

        return view('reports/cash', [
            'title'       => 'Laporan Arus Kas',
            'startDate'   => $startDate,
            'endDate'     => $endDate,
            'operational' => $operational,
            'equity'      => $equity,
            'opIn'        => $opIn,
            'opOut'       => $opOut,
            'eqIn'        => $eqIn,
            'eqOut'       => $eqOut,
        ]);
    }

    public function profitLoss()
    {
        $db        = db_connect();
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-t');

        $salesAgg = $db->table('sales')
            ->select('COALESCE(SUM(subtotal),0) AS gross_sales, COALESCE(SUM(discount_amount),0) AS discounts, COALESCE(SUM(total_cogs),0) AS gross_cogs')
            ->where('status', 'posted')
            ->where('DATE(sale_date) >=', $startDate)
            ->where('DATE(sale_date) <=', $endDate)
            ->get()->getRowArray();

        $retAgg = $db->table('returns')
            ->select('COALESCE(SUM(total_amount),0) AS sales_returns, COALESCE(SUM(total_cogs_reversed),0) AS cogs_reversed')
            ->where('return_type', 'sale')
            ->where('status', 'approved')
            ->where('return_date >=', $startDate)
            ->where('return_date <=', $endDate)
            ->get()->getRowArray();

        $grossSales   = (float) ($salesAgg['gross_sales'] ?? 0);
        $discounts    = (float) ($salesAgg['discounts'] ?? 0);
        $salesReturns = (float) ($retAgg['sales_returns'] ?? 0);
        $netSales     = $grossSales - $discounts - $salesReturns;

        $grossCogs    = (float) ($salesAgg['gross_cogs'] ?? 0);
        $cogsReversed = (float) ($retAgg['cogs_reversed'] ?? 0);
        $netCogs      = $grossCogs - $cogsReversed;

        $grossProfit  = $netSales - $netCogs;

        $expenseRows = $db->table('expenses e')
            ->select('ec.name AS category_name, COALESCE(SUM(e.amount),0) AS total')
            ->join('expense_categories ec', 'ec.id = e.expense_category_id')
            ->where('e.expense_date >=', $startDate)
            ->where('e.expense_date <=', $endDate)
            ->groupBy('ec.id, ec.name')
            ->orderBy('ec.code', 'ASC')
            ->get()->getResultArray();

        $totalExpenses = array_reduce($expenseRows, static fn($c, $r) => $c + (float) $r['total'], 0.0);

        $opnameAdj = (float) ($db->table('stock_opname_items soi')
            ->select('COALESCE(SUM(soi.diff_value),0) AS total')
            ->join('stock_opnames so', 'so.id = soi.stock_opname_id')
            ->where('so.status', 'approved')
            ->where('so.opname_date >=', $startDate)
            ->where('so.opname_date <=', $endDate)
            ->get()->getRowArray()['total'] ?? 0);

        $profitBeforeTax = $grossProfit - $totalExpenses + $opnameAdj;

        return view('reports/profit_loss', [
            'title'           => 'Laporan Laba Rugi',
            'startDate'       => $startDate,
            'endDate'         => $endDate,
            'grossSales'      => $grossSales,
            'discounts'       => $discounts,
            'salesReturns'    => $salesReturns,
            'netSales'        => $netSales,
            'grossCogs'       => $grossCogs,
            'cogsReversed'    => $cogsReversed,
            'netCogs'         => $netCogs,
            'grossProfit'     => $grossProfit,
            'expenseRows'     => $expenseRows,
            'totalExpenses'   => $totalExpenses,
            'opnameAdj'       => $opnameAdj,
            'profitBeforeTax' => $profitBeforeTax,
        ]);
    }
}
