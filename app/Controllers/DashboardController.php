<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function index()
    {
        $db        = db_connect();
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-t');
        $today     = date('Y-m-d');

        $salesTotal = (float) ($db->table('sales')
            ->selectSum('total_amount')
            ->where('status', 'posted')
            ->where('DATE(sale_date) >=', $startDate)
            ->where('DATE(sale_date) <=', $endDate)
            ->get()->getRowArray()['total_amount'] ?? 0);

        $salesToday = (float) ($db->table('sales')
            ->selectSum('total_amount')
            ->where('status', 'posted')
            ->where('DATE(sale_date)', $today)
            ->get()->getRowArray()['total_amount'] ?? 0);

        $salesCountPeriod = $db->table('sales')
            ->where('status', 'posted')
            ->where('DATE(sale_date) >=', $startDate)
            ->where('DATE(sale_date) <=', $endDate)
            ->countAllResults();

        $salesCountToday = $db->table('sales')
            ->where('status', 'posted')
            ->where('DATE(sale_date)', $today)
            ->countAllResults();

        $purchasesTotal = (float) ($db->table('purchases')
            ->selectSum('total_amount')
            ->where('status', 'posted')
            ->where('purchase_date >=', $startDate)
            ->where('purchase_date <=', $endDate)
            ->get()->getRowArray()['total_amount'] ?? 0);

        $receivableBalance = (float) ($db->table('receivables')
            ->selectSum('remaining_amount')
            ->whereIn('status', ['unpaid', 'partial'])
            ->get()->getRowArray()['remaining_amount'] ?? 0);

        $payableBalance = (float) ($db->table('payables')
            ->selectSum('remaining_amount')
            ->whereIn('status', ['unpaid', 'partial'])
            ->get()->getRowArray()['remaining_amount'] ?? 0);

        $invRow = $db->query('SELECT COALESCE(SUM(stock_qty * avg_cost), 0) AS total_value FROM products WHERE is_active = 1')->getRowArray();
        $inventoryValue = (float) ($invRow['total_value'] ?? 0);

        $lowStockProducts = $db->table('products p')
            ->select('p.id, p.code, p.name, p.stock_qty, p.min_stock, u.name AS unit_name, c.name AS category_name')
            ->join('units u', 'u.id = p.base_unit_id')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.is_active', 1)
            ->where('p.stock_qty <= p.min_stock', null, false)
            ->orderBy('p.stock_qty', 'ASC')
            ->get()->getResultArray();

        $recentSales = $db->table('sales s')
            ->select('s.*, c.name AS customer_name, u.full_name AS cashier_name')
            ->join('customers c', 'c.id = s.customer_id', 'left')
            ->join('users u', 'u.id = s.user_id')
            ->orderBy('s.sale_date', 'DESC')
            ->limit(8)
            ->get()->getResultArray();

        $pendingReturns = $db->table('returns')
            ->whereIn('status', ['pending', 'processed'])
            ->countAllResults();

        $pendingOpnames = $db->table('stock_opnames')
            ->where('status', 'pending')
            ->countAllResults();

        $dueLimit = date('Y-m-d', strtotime('+7 days'));
        $dueReceivables = $db->table('receivables r')
            ->select('r.id, r.remaining_amount, r.due_date, s.invoice_no, c.name AS customer_name')
            ->join('sales s', 's.id = r.sale_id')
            ->join('customers c', 'c.id = r.customer_id')
            ->whereIn('r.status', ['unpaid', 'partial'])
            ->where('r.due_date IS NOT NULL', null, false)
            ->where('r.due_date <=', $dueLimit)
            ->orderBy('r.due_date', 'ASC')
            ->limit(5)
            ->get()->getResultArray();

        $duePayables = $db->table('payables p')
            ->select('p.id, p.remaining_amount, p.due_date, pu.purchase_no, sup.name AS supplier_name')
            ->join('purchases pu', 'pu.id = p.purchase_id')
            ->join('suppliers sup', 'sup.id = p.supplier_id')
            ->whereIn('p.status', ['unpaid', 'partial'])
            ->where('p.due_date IS NOT NULL', null, false)
            ->where('p.due_date <=', $dueLimit)
            ->orderBy('p.due_date', 'ASC')
            ->limit(5)
            ->get()->getResultArray();

        // Chart 1: Tren harian Penjualan vs Pembelian dalam periode
        $salesDaily = $db->table('sales')
            ->select('DATE(sale_date) AS dt, COALESCE(SUM(total_amount),0) AS total')
            ->where('status', 'posted')
            ->where('DATE(sale_date) >=', $startDate)
            ->where('DATE(sale_date) <=', $endDate)
            ->groupBy('DATE(sale_date)')
            ->get()->getResultArray();

        $purchasesDaily = $db->table('purchases')
            ->select('purchase_date AS dt, COALESCE(SUM(total_amount),0) AS total')
            ->where('status', 'posted')
            ->where('purchase_date >=', $startDate)
            ->where('purchase_date <=', $endDate)
            ->groupBy('purchase_date')
            ->get()->getResultArray();

        $salesByDate = [];
        foreach ($salesDaily as $r) {
            $salesByDate[$r['dt']] = (float) $r['total'];
        }
        $purchByDate = [];
        foreach ($purchasesDaily as $r) {
            $purchByDate[$r['dt']] = (float) $r['total'];
        }

        $allDates = array_unique(array_merge(array_keys($salesByDate), array_keys($purchByDate)));
        sort($allDates);
        if (empty($allDates)) {
            for ($i = 6; $i >= 0; $i--) {
                $allDates[] = date('Y-m-d', strtotime("-{$i} days"));
            }
        }

        $chartLabels    = [];
        $chartSales     = [];
        $chartPurchases = [];
        foreach ($allDates as $d) {
            $chartLabels[]    = date('d/m', strtotime($d));
            $chartSales[]     = $salesByDate[$d] ?? 0.0;
            $chartPurchases[] = $purchByDate[$d] ?? 0.0;
        }

        // Chart 2: Top 5 Barang Terlaris pada periode
        $topProducts = $db->table('sale_items si')
            ->select('p.name AS product_name, COALESCE(SUM(si.base_qty),0) AS total_qty, COALESCE(SUM(si.subtotal),0) AS total_sales')
            ->join('sales s', 's.id = si.sale_id')
            ->join('products p', 'p.id = si.product_id')
            ->where('s.status', 'posted')
            ->where('DATE(s.sale_date) >=', $startDate)
            ->where('DATE(s.sale_date) <=', $endDate)
            ->groupBy('p.id, p.name')
            ->orderBy('total_sales', 'DESC')
            ->limit(5)
            ->get()->getResultArray();

        return view('dashboard/index', [
            'title'             => 'Dashboard',
            'startDate'         => $startDate,
            'endDate'           => $endDate,
            'salesTotal'        => $salesTotal,
            'salesCountPeriod'  => $salesCountPeriod,
            'salesToday'        => $salesToday,
            'salesCountToday'   => $salesCountToday,
            'purchasesTotal'    => $purchasesTotal,
            'receivableBalance' => $receivableBalance,
            'payableBalance'    => $payableBalance,
            'inventoryValue'    => $inventoryValue,
            'lowStockProducts'  => $lowStockProducts,
            'recentSales'       => $recentSales,
            'pendingReturns'    => $pendingReturns,
            'pendingOpnames'    => $pendingOpnames,
            'dueReceivables'    => $dueReceivables,
            'duePayables'       => $duePayables,
            'chartLabels'       => $chartLabels,
            'chartSales'        => $chartSales,
            'chartPurchases'    => $chartPurchases,
            'topProducts'       => $topProducts,
        ]);
    }
}
