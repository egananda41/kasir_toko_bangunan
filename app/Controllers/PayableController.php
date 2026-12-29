<?php

namespace App\Controllers;

use App\Services\PaymentService;

class PayableController extends BaseController
{
    public function index()
    {
        $db     = db_connect();
        $status = trim((string) $this->request->getGet('status'));

        $builder = $db->table('payables p')
            ->select('p.*, pr.purchase_no, pr.purchase_date, s.name AS supplier_name')
            ->join('purchases pr', 'pr.id = p.purchase_id')
            ->join('suppliers s', 's.id = p.supplier_id');

        if ($status !== '') {
            $builder->where('p.status', $status);
        }

        $payables = $builder->orderBy('p.due_date', 'ASC')->orderBy('p.id', 'DESC')->get()->getResultArray();

        return view('payables/index', [
            'title'    => 'Utang Pemasok',
            'payables' => $payables,
            'status'   => $status,
        ]);
    }

    public function show(int $id)
    {
        $db   = db_connect();
        $item = $db->table('payables p')
            ->select('p.*, pr.purchase_no, pr.purchase_date, s.name AS supplier_name, s.phone AS supplier_phone')
            ->join('purchases pr', 'pr.id = p.purchase_id')
            ->join('suppliers s', 's.id = p.supplier_id')
            ->where('p.id', $id)
            ->get()->getRowArray();

        if (!$item) {
            return redirect()->to('/utang')->with('error', 'Data utang tidak ditemukan.');
        }

        $payments = $db->table('payments pay')
            ->select('pay.*, u.full_name AS user_name')
            ->join('users u', 'u.id = pay.user_id')
            ->where('pay.payment_for', 'payable')
            ->where('pay.reference_id', $id)
            ->orderBy('pay.payment_date', 'DESC')
            ->get()->getResultArray();

        return view('payables/show', [
            'title'    => 'Detail Utang ' . $item['purchase_no'],
            'payable'  => $item,
            'payments' => $payments,
        ]);
    }

    public function pay(int $id)
    {
        try {
            $service = new PaymentService();
            $service->payPayable($id, [
                'payment_date'   => $this->request->getPost('payment_date'),
                'amount'         => $this->request->getPost('amount'),
                'payment_method' => $this->request->getPost('payment_method'),
                'notes'          => $this->request->getPost('notes'),
            ], (int) session()->get('user_id'));

            return redirect()->to('/utang/' . $id)->with('success', 'Pembayaran utang pemasok berhasil dicatat.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
