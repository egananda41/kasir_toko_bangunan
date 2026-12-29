<?php

namespace App\Controllers;

use App\Services\NumberGeneratorService;
use App\Services\PurchaseService;

class PurchaseController extends BaseController
{
    public function index()
    {
        $db         = db_connect();
        $startDate  = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate    = $this->request->getGet('end_date') ?: date('Y-m-t');
        $supplierId = (int) $this->request->getGet('supplier_id');
        $payType    = trim((string) $this->request->getGet('payment_type'));
        $status     = trim((string) $this->request->getGet('status'));

        $builder = $db->table('purchases p')
            ->select('p.*, s.name AS supplier_name, u.full_name AS creator_name')
            ->join('suppliers s', 's.id = p.supplier_id')
            ->join('users u', 'u.id = p.user_id')
            ->where('p.purchase_date >=', $startDate)
            ->where('p.purchase_date <=', $endDate);

        if ($supplierId > 0) {
            $builder->where('p.supplier_id', $supplierId);
        }
        if ($payType !== '') {
            $builder->where('p.payment_type', $payType);
        }
        if ($status !== '') {
            $builder->where('p.status', $status);
        }

        $purchases = $builder->orderBy('p.purchase_date', 'DESC')->orderBy('p.id', 'DESC')->get()->getResultArray();
        $suppliers = $db->table('suppliers')->orderBy('name', 'ASC')->get()->getResultArray();

        return view('purchases/index', [
            'title'      => 'Pembelian Barang',
            'purchases'  => $purchases,
            'suppliers'  => $suppliers,
            'startDate'  => $startDate,
            'endDate'    => $endDate,
            'supplierId' => $supplierId,
            'payType'    => $payType,
            'status'     => $status,
        ]);
    }

    public function create()
    {
        $db = db_connect();

        $products = $db->table('products p')
            ->select('p.id, p.code, p.name, p.base_unit_id, p.avg_cost, p.sell_price, p.stock_qty, p.min_stock, u.name AS base_unit_name')
            ->join('units u', 'u.id = p.base_unit_id')
            ->where('p.is_active', 1)
            ->orderBy('p.name', 'ASC')
            ->get()->getResultArray();

        $conversionsRaw = $db->table('product_unit_conversions puc')
            ->select('puc.product_id, puc.unit_id, puc.conversion_factor, u.name AS unit_name')
            ->join('units u', 'u.id = puc.unit_id')
            ->get()->getResultArray();

        $convMap = [];
        foreach ($conversionsRaw as $conv) {
            $convMap[$conv['product_id']][] = [
                'unit_id'           => (int) $conv['unit_id'],
                'unit_name'         => $conv['unit_name'],
                'conversion_factor' => (float) $conv['conversion_factor'],
            ];
        }

        foreach ($products as &$p) {
            $units = [
                [
                    'unit_id'           => (int) $p['base_unit_id'],
                    'unit_name'         => $p['base_unit_name'],
                    'conversion_factor' => 1.0,
                ],
            ];
            if (!empty($convMap[$p['id']])) {
                foreach ($convMap[$p['id']] as $c) {
                    if ($c['unit_id'] !== (int) $p['base_unit_id']) {
                        $units[] = $c;
                    }
                }
            }
            $p['units'] = $units;
        }
        unset($p);

        $lowStockPrefill = [];
        if ($this->request->getGet('low_stock') === '1') {
            foreach ($products as $p) {
                if ((float) $p['stock_qty'] <= (float) $p['min_stock']) {
                    $suggestedQty = max(1, (int) ceil(((float) $p['min_stock'] * 2) - (float) $p['stock_qty']));
                    $lowStockPrefill[] = [
                        'product_id' => (int) $p['id'],
                        'qty'        => $suggestedQty,
                    ];
                }
            }
        }

        return view('purchases/create', [
            'title'           => 'Tambah Pembelian',
            'suppliers'       => $db->table('suppliers')->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray(),
            'products'        => $products,
            'nextNo'          => NumberGeneratorService::generate('purchases', 'purchase_no', 'PO'),
            'lowStockPrefill' => $lowStockPrefill,
        ]);
    }

    public function store()
    {
        $productIds = (array) $this->request->getPost('product_id');
        $unitIds    = (array) $this->request->getPost('unit_id');
        $qtys       = (array) $this->request->getPost('qty');
        $unitCosts  = (array) $this->request->getPost('unit_cost');

        $items = [];
        foreach ($productIds as $i => $pid) {
            if ((int) $pid > 0) {
                $items[] = [
                    'product_id' => (int) $pid,
                    'unit_id'    => (int) ($unitIds[$i] ?? 0),
                    'qty'        => (float) ($qtys[$i] ?? 0),
                    'unit_cost'  => (float) ($unitCosts[$i] ?? 0),
                ];
            }
        }

        $payload = [
            'purchase_no'     => $this->request->getPost('purchase_no'),
            'supplier_id'     => $this->request->getPost('supplier_id'),
            'purchase_date'   => $this->request->getPost('purchase_date'),
            'payment_type'    => $this->request->getPost('payment_type'),
            'due_date'        => $this->request->getPost('due_date'),
            'discount_amount' => $this->request->getPost('discount_amount'),
            'paid_amount'     => $this->request->getPost('paid_amount'),
            'notes'           => $this->request->getPost('notes'),
            'items'           => $items,
        ];

        try {
            $service    = new PurchaseService();
            $purchaseId = $service->createPurchase($payload, (int) session()->get('user_id'));

            return redirect()->to('/pembelian/' . $purchaseId)->with('success', 'Pembelian berhasil disimpan dan stok diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(int $id)
    {
        $db       = db_connect();
        $purchase = $db->table('purchases p')
            ->select('p.*, s.name AS supplier_name, u.full_name AS creator_name, a.full_name AS approver_name')
            ->join('suppliers s', 's.id = p.supplier_id')
            ->join('users u', 'u.id = p.user_id')
            ->join('users a', 'a.id = p.approved_by', 'left')
            ->where('p.id', $id)
            ->get()->getRowArray();

        if (!$purchase) {
            return redirect()->to('/pembelian')->with('error', 'Data pembelian tidak ditemukan.');
        }

        $items = $db->table('purchase_items pi')
            ->select('pi.*, pr.code AS product_code, pr.name AS product_name, u.name AS unit_name, bu.name AS base_unit_name')
            ->join('products pr', 'pr.id = pi.product_id')
            ->join('units u', 'u.id = pi.unit_id')
            ->join('units bu', 'bu.id = pr.base_unit_id')
            ->where('pi.purchase_id', $id)
            ->get()->getResultArray();

        return view('purchases/show', [
            'title'    => 'Detail Pembelian ' . $purchase['purchase_no'],
            'purchase' => $purchase,
            'items'    => $items,
        ]);
    }

    public function approve(int $id)
    {
        try {
            $service = new PurchaseService();
            $service->approvePurchase($id, (int) session()->get('user_id'));

            return redirect()->to('/pembelian/' . $id)->with('success', 'Pembelian berhasil disetujui.');
        } catch (\Throwable $e) {
            return redirect()->to('/pembelian/' . $id)->with('error', $e->getMessage());
        }
    }
}
