<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;

class ProductController extends BaseController
{
    public function index()
    {
        $db       = db_connect();
        $search   = trim((string) $this->request->getGet('q'));
        $catId    = (int) $this->request->getGet('category_id');

        $builder = $db->table('products p')
            ->select('p.*, c.name AS category_name, u.name AS base_unit_name, u.code AS base_unit_code')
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

        $products = $builder->orderBy('p.code', 'ASC')->get()->getResultArray();

        $conversionsRaw = $db->table('product_unit_conversions puc')
            ->select('puc.*, u.name AS unit_name, u.code AS unit_code')
            ->join('units u', 'u.id = puc.unit_id')
            ->get()->getResultArray();

        $conversions = [];
        foreach ($conversionsRaw as $conv) {
            $conversions[$conv['product_id']][] = $conv;
        }

        $categories = $db->table('categories')->orderBy('name', 'ASC')->get()->getResultArray();

        return view('master/products/index', [
            'title'       => 'Data Barang',
            'products'    => $products,
            'conversions' => $conversions,
            'categories'  => $categories,
            'search'      => $search,
            'catId'       => $catId,
        ]);
    }

    public function create()
    {
        $db = db_connect();
        return view('master/products/form', [
            'title'       => 'Tambah Barang',
            'product'     => null,
            'nextCode'    => $this->generateNextCode($db),
            'conversions' => [],
            'categories'  => $db->table('categories')->orderBy('name', 'ASC')->get()->getResultArray(),
            'units'       => $db->table('units')->orderBy('name', 'ASC')->get()->getResultArray(),
        ]);
    }

    private function generateNextCode($db): string
    {
        $rows = $db->table('products')
            ->select('code')
            ->like('code', 'BRG-', 'after')
            ->get()
            ->getResultArray();

        $maxNum = 0;
        foreach ($rows as $row) {
            if (preg_match('/^BRG-(\d+)$/i', trim((string) $row['code']), $m)) {
                $num = (int) $m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        return 'BRG-' . str_pad((string) ($maxNum + 1), 3, '0', STR_PAD_LEFT);
    }

    public function store()
    {
        $db   = db_connect();
        $code = trim((string) $this->request->getPost('code'));
        if ($code === '') {
            $code = $this->generateNextCode($db);
        }

        $rules = [
            'name'         => 'required|max_length[150]',
            'category_id'  => 'required|is_natural_no_zero',
            'base_unit_id' => 'required|is_natural_no_zero',
            'sell_price'   => 'required|numeric|greater_than_equal_to[0]',
            'avg_cost'     => 'permit_empty|numeric|greater_than_equal_to[0]',
            'stock_qty'    => 'permit_empty|numeric|greater_than_equal_to[0]',
            'min_stock'    => 'permit_empty|numeric|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($db->table('products')->where('code', $code)->get()->getRowArray()) {
            return redirect()->back()->withInput()->with('error', "Kode barang {$code} sudah digunakan.");
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();

        $data = [
            'category_id'  => (int) $this->request->getPost('category_id'),
            'base_unit_id' => (int) $this->request->getPost('base_unit_id'),
            'code'         => $code,
            'name'         => trim((string) $this->request->getPost('name')),
            'sell_price'   => (float) $this->request->getPost('sell_price'),
            'avg_cost'     => (float) ($this->request->getPost('avg_cost') ?: 0),
            'stock_qty'    => (float) ($this->request->getPost('stock_qty') ?: 0),
            'min_stock'    => (float) ($this->request->getPost('min_stock') ?: 0),
            'is_active'    => (int) ($this->request->getPost('is_active') ? 1 : 0),
            'created_at'   => $now,
            'updated_at'   => $now,
        ];

        $db->table('products')->insert($data);
        $productId = (int) $db->insertID();

        $this->saveConversions($db, $productId, $now);
        $this->savePriceTiers($db, $productId, $now);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data barang.');
        }

        AuditLogModel::record('master', 'product_created', "Menambah barang {$data['code']} - {$data['name']}", 'products', $productId, null, $data);

        return redirect()->to('/master/produk')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $db      = db_connect();
        $product = $db->table('products')->where('id', $id)->get()->getRowArray();

        if (!$product) {
            return redirect()->to('/master/produk')->with('error', 'Data barang tidak ditemukan.');
        }

        $conversions = $db->table('product_unit_conversions')
            ->where('product_id', $id)
            ->get()->getResultArray();

        $priceTiers = $db->tableExists('product_price_tiers')
            ? $db->table('product_price_tiers')->where('product_id', $id)->orderBy('min_qty', 'ASC')->get()->getResultArray()
            : [];

        return view('master/products/form', [
            'title'       => 'Edit Barang',
            'product'     => $product,
            'conversions' => $conversions,
            'priceTiers'  => $priceTiers,
            'categories'  => $db->table('categories')->orderBy('name', 'ASC')->get()->getResultArray(),
            'units'       => $db->table('units')->orderBy('name', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function update(int $id)
    {
        $db      = db_connect();
        $product = $db->table('products')->where('id', $id)->get()->getRowArray();

        if (!$product) {
            return redirect()->to('/master/produk')->with('error', 'Data barang tidak ditemukan.');
        }

        $rules = [
            'code'         => "required|max_length[50]|is_unique[products.code,id,{$id}]",
            'name'         => 'required|max_length[150]',
            'category_id'  => 'required|is_natural_no_zero',
            'base_unit_id' => 'required|is_natural_no_zero',
            'sell_price'   => 'required|numeric|greater_than_equal_to[0]',
            'min_stock'    => 'permit_empty|numeric|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $now = date('Y-m-d H:i:s');
        $db->transStart();

        $data = [
            'category_id'  => (int) $this->request->getPost('category_id'),
            'base_unit_id' => (int) $this->request->getPost('base_unit_id'),
            'code'         => trim((string) $this->request->getPost('code')),
            'name'         => trim((string) $this->request->getPost('name')),
            'sell_price'   => (float) $this->request->getPost('sell_price'),
            'min_stock'    => (float) ($this->request->getPost('min_stock') ?: 0),
            'is_active'    => (int) ($this->request->getPost('is_active') ? 1 : 0),
            'updated_at'   => $now,
        ];

        $db->table('products')->where('id', $id)->update($data);
        $db->table('product_unit_conversions')->where('product_id', $id)->delete();
        $this->saveConversions($db, $id, $now);
        if ($db->tableExists('product_price_tiers')) {
            $db->table('product_price_tiers')->where('product_id', $id)->delete();
            $this->savePriceTiers($db, $id, $now);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui data barang.');
        }

        AuditLogModel::record('master', 'product_updated', "Memperbarui barang {$data['code']} - {$data['name']}", 'products', $id, $product, $data);

        return redirect()->to('/master/produk')->with('success', 'Data barang berhasil diperbarui.');
    }

    private function savePriceTiers($db, int $productId, string $now): void
    {
        if (!$db->tableExists('product_price_tiers')) {
            return;
        }
        $minQtys = (array) $this->request->getPost('tier_min_qty');
        $prices  = (array) $this->request->getPost('tier_price');
        $seen    = [];

        foreach ($minQtys as $i => $qty) {
            $minQty = (float) $qty;
            $price  = (float) ($prices[$i] ?? 0);
            if ($minQty > 0 && $price > 0 && !isset($seen[(string) $minQty])) {
                $seen[(string) $minQty] = true;
                $db->table('product_price_tiers')->insert([
                    'product_id' => $productId,
                    'min_qty'    => $minQty,
                    'price'      => $price,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    private function saveConversions($db, int $productId, string $now): void
    {
        $unitIds   = (array) $this->request->getPost('conv_unit_id');
        $factors   = (array) $this->request->getPost('conv_factor');
        $prices    = (array) $this->request->getPost('conv_sell_price');
        $seenUnits = [];

        foreach ($unitIds as $i => $unitId) {
            $uId    = (int) $unitId;
            $factor = (float) ($factors[$i] ?? 0);
            $price  = isset($prices[$i]) && $prices[$i] !== '' ? (float) $prices[$i] : null;

            if ($uId > 0 && $factor > 0 && !isset($seenUnits[$uId])) {
                $seenUnits[$uId] = true;
                $db->table('product_unit_conversions')->insert([
                    'product_id'        => $productId,
                    'unit_id'           => $uId,
                    'conversion_factor' => $factor,
                    'sell_price'        => $price,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
            }
        }
    }
}
