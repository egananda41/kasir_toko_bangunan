<?php

namespace App\Controllers;

use App\Services\NumberGeneratorService;
use App\Services\StockOpnameService;

class StockOpnameController extends BaseController
{
    public function index()
    {
        $opnames = db_connect()->table('stock_opnames so')
            ->select('so.*, c.full_name AS creator_name, a.full_name AS approver_name')
            ->join('users c', 'c.id = so.created_by')
            ->join('users a', 'a.id = so.approved_by', 'left')
            ->orderBy('so.opname_date', 'DESC')
            ->orderBy('so.id', 'DESC')
            ->get()->getResultArray();

        return view('inventory/opnames/index', [
            'title'   => 'Stok Opname',
            'opnames' => $opnames,
        ]);
    }

    public function create()
    {
        $products = db_connect()->table('products p')
            ->select('p.id, p.code, p.name, p.stock_qty, p.avg_cost, u.name AS unit_name')
            ->join('units u', 'u.id = p.base_unit_id')
            ->where('p.is_active', 1)
            ->orderBy('p.code', 'ASC')
            ->get()->getResultArray();

        return view('inventory/opnames/create', [
            'title'    => 'Buat Stok Opname',
            'products' => $products,
            'nextNo'   => NumberGeneratorService::generate('stock_opnames', 'opname_no', 'OPN'),
        ]);
    }

    public function store()
    {
        $payload = [
            'opname_no'   => $this->request->getPost('opname_no'),
            'opname_date' => $this->request->getPost('opname_date'),
            'notes'       => $this->request->getPost('notes'),
            'items'       => (array) $this->request->getPost('items'),
        ];

        try {
            $service  = new StockOpnameService();
            $opnameId = $service->createOpname($payload, (int) session()->get('user_id'));

            return redirect()->to('/persediaan/opname/' . $opnameId)->with('success', 'Stok opname berhasil diajukan dan menunggu persetujuan Pemilik.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(int $id)
    {
        $db     = db_connect();
        $opname = $db->table('stock_opnames so')
            ->select('so.*, c.full_name AS creator_name, a.full_name AS approver_name')
            ->join('users c', 'c.id = so.created_by')
            ->join('users a', 'a.id = so.approved_by', 'left')
            ->where('so.id', $id)
            ->get()->getRowArray();

        if (!$opname) {
            return redirect()->to('/persediaan/opname')->with('error', 'Data stok opname tidak ditemukan.');
        }

        $items = $db->table('stock_opname_items soi')
            ->select('soi.*, p.code AS product_code, p.name AS product_name, u.name AS unit_name')
            ->join('products p', 'p.id = soi.product_id')
            ->join('units u', 'u.id = p.base_unit_id')
            ->where('soi.stock_opname_id', $id)
            ->get()->getResultArray();

        return view('inventory/opnames/show', [
            'title'  => 'Detail Stok Opname ' . $opname['opname_no'],
            'opname' => $opname,
            'items'  => $items,
        ]);
    }

    public function approve(int $id)
    {
        try {
            $service = new StockOpnameService();
            $service->approveOpname($id, (int) session()->get('user_id'));

            return redirect()->to('/persediaan/opname/' . $id)->with('success', 'Stok opname berhasil disetujui dan stok telah disesuaikan.');
        } catch (\Throwable $e) {
            return redirect()->to('/persediaan/opname/' . $id)->with('error', $e->getMessage());
        }
    }
}
