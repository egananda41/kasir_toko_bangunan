<?php

namespace App\Controllers;

class InventoryController extends BaseController
{
    public function stocks()
    {
        $db     = db_connect();
        $search = trim((string) $this->request->getGet('q'));
        $catId  = (int) $this->request->getGet('category_id');

        $builder = $db->table('products p')
            ->select('p.*, c.name AS category_name, u.name AS unit_name')
            ->join('categories c', 'c.id = p.category_id')
            ->join('units u', 'u.id = p.base_unit_id');

        if ($search !== '') {
            $builder->groupStart()
                ->like('p.code', $search)
                ->orLike('p.name', $search)
                ->groupEnd();
        }
        if ($catId > 0) {
            $builder->where('p.category_id', $catId);
        }

        $products   = $builder->orderBy('p.code', 'ASC')->get()->getResultArray();
        $categories = $db->table('categories')->orderBy('name', 'ASC')->get()->getResultArray();

        return view('inventory/stocks', [
            'title'      => 'Stok Barang (Perpetual)',
            'products'   => $products,
            'categories' => $categories,
            'search'     => $search,
            'catId'      => $catId,
        ]);
    }

    public function movements()
    {
        $db        = db_connect();
        $productId = (int) $this->request->getGet('product_id');
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-t');

        $builder = $db->table('stock_movements sm')
            ->select('sm.*, p.code AS product_code, p.name AS product_name, u.name AS unit_name')
            ->join('products p', 'p.id = sm.product_id')
            ->join('units u', 'u.id = p.base_unit_id')
            ->where('DATE(sm.movement_date) >=', $startDate)
            ->where('DATE(sm.movement_date) <=', $endDate);

        if ($productId > 0) {
            $builder->where('sm.product_id', $productId);
        }

        $movements = $builder->orderBy('sm.movement_date', 'DESC')->orderBy('sm.id', 'DESC')->get()->getResultArray();
        $products  = $db->table('products')->orderBy('name', 'ASC')->get()->getResultArray();

        return view('inventory/movements', [
            'title'     => 'Kartu Mutasi Stok',
            'movements' => $movements,
            'products'  => $products,
            'productId' => $productId,
            'startDate' => $startDate,
            'endDate'   => $endDate,
        ]);
    }

    public function stockCard(int $productId)
    {
        $db        = db_connect();
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-t');

        $product = $db->table('products p')
            ->select('p.*, c.name AS category_name, u.name AS unit_name')
            ->join('categories c', 'c.id = p.category_id')
            ->join('units u', 'u.id = p.base_unit_id')
            ->where('p.id', $productId)
            ->get()->getRowArray();

        if (!$product) {
            return redirect()->to('/persediaan/stok')->with('error', 'Barang tidak ditemukan.');
        }

        // Hitung saldo awal sebelum startDate
        $prevRows = $db->table('stock_movements')
            ->select('movement_type, qty')
            ->where('product_id', $productId)
            ->where('DATE(movement_date) <', $startDate)
            ->get()->getResultArray();

        $openingBalance = 0.0;
        foreach ($prevRows as $pr) {
            $openingBalance += $pr['movement_type'] === 'in' ? (float) $pr['qty'] : -(float) $pr['qty'];
        }

        $movements = $db->table('stock_movements')
            ->where('product_id', $productId)
            ->where('DATE(movement_date) >=', $startDate)
            ->where('DATE(movement_date) <=', $endDate)
            ->orderBy('movement_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $running = $openingBalance;
        foreach ($movements as &$m) {
            $qty = (float) $m['qty'];
            $running += $m['movement_type'] === 'in' ? $qty : -$qty;
            $m['running_balance'] = $running;
        }
        unset($m);

        return view('inventory/stock_card', [
            'title'          => 'Kartu Stok - ' . $product['name'],
            'product'        => $product,
            'openingBalance' => $openingBalance,
            'movements'      => $movements,
            'startDate'      => $startDate,
            'endDate'        => $endDate,
        ]);
    }
}
