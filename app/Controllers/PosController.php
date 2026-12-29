<?php

namespace App\Controllers;

use App\Services\SaleService;
use App\Services\ShiftService;

class PosController extends BaseController
{
    public function index()
    {
        $db = db_connect();

        $products = $db->table('products p')
            ->select('p.id, p.code, p.name, p.category_id, p.sell_price, p.stock_qty, p.min_stock, p.base_unit_id, c.name AS category_name, u.name AS base_unit_name')
            ->join('categories c', 'c.id = p.category_id')
            ->join('units u', 'u.id = p.base_unit_id')
            ->where('p.is_active', 1)
            ->orderBy('p.name', 'ASC')
            ->get()->getResultArray();

        $conversionsRaw = $db->table('product_unit_conversions puc')
            ->select('puc.*, u.name AS unit_name')
            ->join('units u', 'u.id = puc.unit_id')
            ->get()->getResultArray();

        $convMap = [];
        foreach ($conversionsRaw as $conv) {
            $convMap[$conv['product_id']][] = [
                'unit_id'           => (int) $conv['unit_id'],
                'unit_name'         => $conv['unit_name'],
                'conversion_factor' => (float) $conv['conversion_factor'],
                'sell_price'        => $conv['sell_price'] !== null ? (float) $conv['sell_price'] : null,
            ];
        }

        $tierMap = [];
        if ($db->tableExists('product_price_tiers')) {
            $tiersRaw = $db->table('product_price_tiers')
                ->orderBy('min_qty', 'ASC')
                ->get()->getResultArray();
            foreach ($tiersRaw as $t) {
                $tierMap[$t['product_id']][] = [
                    'min_qty' => (float) $t['min_qty'],
                    'price'   => (float) $t['price'],
                ];
            }
        }

        foreach ($products as &$p) {
            $units = [
                [
                    'unit_id'           => (int) $p['base_unit_id'],
                    'unit_name'         => $p['base_unit_name'],
                    'conversion_factor' => 1.0,
                    'sell_price'        => (float) $p['sell_price'],
                ],
            ];
            if (!empty($convMap[$p['id']])) {
                foreach ($convMap[$p['id']] as $c) {
                    if ($c['unit_id'] !== (int) $p['base_unit_id']) {
                        $c['sell_price'] = $c['sell_price'] ?? ((float) $p['sell_price'] * $c['conversion_factor']);
                        $units[] = $c;
                    }
                }
            }
            $p['units'] = $units;
            $p['tiers'] = $tierMap[$p['id']] ?? [];
        }
        unset($p);

        $customers    = $db->table('customers')->where('is_active', 1)->orderBy('code', 'ASC')->get()->getResultArray();
        $categories   = $db->table('categories')->orderBy('name', 'ASC')->get()->getResultArray();
        $cashAccounts = $db->tableExists('cash_accounts')
            ? $db->table('cash_accounts')->where('is_active', 1)->orderBy('is_default', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray()
            : [];
        $activeShift = $db->tableExists('cashier_shifts')
            ? (new ShiftService())->getActiveShift((int) session()->get('user_id'))
            : null;

        return view('pos/index', [
            'title'        => 'Kasir',
            'products'     => $products,
            'customers'    => $customers,
            'categories'   => $categories,
            'cashAccounts' => $cashAccounts,
            'activeShift'  => $activeShift,
        ]);
    }

    public function store()
    {
        $paymentsRaw = (array) $this->request->getPost('payments');
        $payments    = [];
        foreach ($paymentsRaw as $pRow) {
            if ((float) ($pRow['amount'] ?? 0) > 0) {
                $payments[] = $pRow;
            }
        }

        $payload = [
            'customer_id'     => $this->request->getPost('customer_id'),
            'payment_type'    => $this->request->getPost('payment_type'),
            'payment_method'  => $this->request->getPost('payment_method'),
            'due_date'        => $this->request->getPost('due_date'),
            'discount_amount' => $this->request->getPost('discount_amount'),
            'paid_amount'     => $this->request->getPost('paid_amount'),
            'notes'           => $this->request->getPost('notes'),
            'items'           => (array) $this->request->getPost('items'),
            'payments'        => $payments,
        ];

        try {
            $service = new SaleService();
            $saleId  = $service->createSale($payload, (int) session()->get('user_id'));

            return redirect()->to('/penjualan/' . $saleId . '/nota')->with('success', 'Transaksi penjualan berhasil disahkan.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
