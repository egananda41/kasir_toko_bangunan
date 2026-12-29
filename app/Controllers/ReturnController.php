<?php

namespace App\Controllers;

use App\Services\NumberGeneratorService;
use App\Services\ReturnService;

class ReturnController extends BaseController
{
    public function index()
    {
        $db     = db_connect();
        $type   = trim((string) $this->request->getGet('return_type'));
        $status = trim((string) $this->request->getGet('status'));

        $builder = $db->table('returns r')
            ->select('r.*, u.full_name AS requester_name')
            ->join('users u', 'u.id = r.requested_by');

        if ($type !== '') {
            $builder->where('r.return_type', $type);
        }
        if ($status !== '') {
            $builder->where('r.status', $status);
        }

        $returns = $builder->orderBy('r.return_date', 'DESC')->orderBy('r.id', 'DESC')->get()->getResultArray();

        return view('returns/index', [
            'title'   => 'Retur & Koreksi',
            'returns' => $returns,
            'type'    => $type,
            'status'  => $status,
        ]);
    }

    public function create()
    {
        $db = db_connect();
        return view('returns/create', [
            'title'     => 'Ajukan Retur',
            'sales'     => $db->table('sales')->select('id, invoice_no, sale_date, total_amount')->where('status', 'posted')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray(),
            'purchases' => $db->table('purchases')->select('id, purchase_no, purchase_date, total_amount')->where('status', 'posted')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray(),
            'nextNo'    => NumberGeneratorService::generate('returns', 'return_no', 'RTR'),
        ]);
    }

    public function originItems()
    {
        $type = $this->request->getGet('type') === 'purchase' ? 'purchase' : 'sale';
        $id   = (int) $this->request->getGet('id');
        $db   = db_connect();

        if ($id <= 0) {
            return $this->response->setJSON([]);
        }

        if ($type === 'sale') {
            $rows = $db->table('sale_items si')
                ->select('si.id AS reference_item_id, si.product_id, si.unit_id, si.qty, si.conversion_factor, si.base_qty, si.returned_base_qty, si.unit_price, p.code AS product_code, p.name AS product_name, u.name AS unit_name')
                ->join('products p', 'p.id = si.product_id')
                ->join('units u', 'u.id = si.unit_id')
                ->where('si.sale_id', $id)
                ->get()->getResultArray();
        } else {
            $rows = $db->table('purchase_items pi')
                ->select('pi.id AS reference_item_id, pi.product_id, pi.unit_id, pi.qty, pi.conversion_factor, pi.base_qty, pi.returned_base_qty, pi.unit_cost AS unit_price, p.code AS product_code, p.name AS product_name, u.name AS unit_name')
                ->join('products p', 'p.id = pi.product_id')
                ->join('units u', 'u.id = pi.unit_id')
                ->where('pi.purchase_id', $id)
                ->get()->getResultArray();
        }

        foreach ($rows as &$r) {
            $factor = (float) $r['conversion_factor'] ?: 1.0;
            $remBase = max(0.0, (float) $r['base_qty'] - (float) $r['returned_base_qty']);
            $r['max_qty'] = round($remBase / $factor, 4);
        }
        unset($r);

        return $this->response->setJSON($rows);
    }

    public function store()
    {
        $payload = [
            'return_no'         => $this->request->getPost('return_no'),
            'return_type'       => $this->request->getPost('return_type'),
            'reference_id'      => $this->request->getPost('reference_id'),
            'return_date'       => $this->request->getPost('return_date'),
            'settlement_method' => $this->request->getPost('settlement_method'),
            'reason'            => $this->request->getPost('reason'),
            'items'             => (array) $this->request->getPost('items'),
        ];

        try {
            $service  = new ReturnService();
            $returnId = $service->createReturn($payload, (int) session()->get('user_id'));

            return redirect()->to('/retur/' . $returnId)->with('success', 'Pengajuan retur berhasil disimpan dan menunggu proses Admin/persetujuan Pemilik.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(int $id)
    {
        $db  = db_connect();
        $ret = $db->table('returns r')
            ->select('r.*, req.full_name AS requester_name, proc.full_name AS processor_name, app.full_name AS approver_name')
            ->join('users req', 'req.id = r.requested_by')
            ->join('users proc', 'proc.id = r.processed_by', 'left')
            ->join('users app', 'app.id = r.approved_by', 'left')
            ->where('r.id', $id)
            ->get()->getRowArray();

        if (!$ret) {
            return redirect()->to('/retur')->with('error', 'Data retur tidak ditemukan.');
        }

        $items = $db->table('return_items ri')
            ->select('ri.*, p.code AS product_code, p.name AS product_name, u.name AS unit_name')
            ->join('products p', 'p.id = ri.product_id')
            ->join('units u', 'u.id = ri.unit_id')
            ->where('ri.return_id', $id)
            ->get()->getResultArray();

        return view('returns/show', [
            'title'  => 'Detail Retur ' . $ret['return_no'],
            'return' => $ret,
            'items'  => $items,
        ]);
    }

    public function process(int $id)
    {
        try {
            $service = new ReturnService();
            $service->processReturn($id, (int) session()->get('user_id'));

            return redirect()->to('/retur/' . $id)->with('success', 'Retur berhasil diproses dan menunggu persetujuan Pemilik.');
        } catch (\Throwable $e) {
            return redirect()->to('/retur/' . $id)->with('error', $e->getMessage());
        }
    }

    public function approve(int $id)
    {
        try {
            $service = new ReturnService();
            $service->approveReturn($id, (int) session()->get('user_id'));

            return redirect()->to('/retur/' . $id)->with('success', 'Retur disetujui. Stok, HPP, kas, dan tagihan telah diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->to('/retur/' . $id)->with('error', $e->getMessage());
        }
    }
}
