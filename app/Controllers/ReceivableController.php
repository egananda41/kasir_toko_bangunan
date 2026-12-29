<?php

namespace App\Controllers;

use App\Services\PaymentService;

class ReceivableController extends BaseController
{
    public function index()
    {
        $db     = db_connect();
        $status = trim((string) $this->request->getGet('status'));

        $builder = $db->table('receivables r')
            ->select('r.*, s.invoice_no, s.sale_date, c.name AS customer_name, c.phone AS customer_phone')
            ->join('sales s', 's.id = r.sale_id')
            ->join('customers c', 'c.id = r.customer_id');

        if ($status !== '') {
            $builder->where('r.status', $status);
        }

        $receivables = $builder->orderBy('r.due_date', 'ASC')->orderBy('r.id', 'DESC')->get()->getResultArray();

        return view('receivables/index', [
            'title'       => 'Piutang Pelanggan',
            'receivables' => $receivables,
            'status'      => $status,
        ]);
    }

    public function show(int $id)
    {
        $db   = db_connect();
        $item = $db->table('receivables r')
            ->select('r.*, s.invoice_no, s.sale_date, c.name AS customer_name, c.phone AS customer_phone')
            ->join('sales s', 's.id = r.sale_id')
            ->join('customers c', 'c.id = r.customer_id')
            ->where('r.id', $id)
            ->get()->getRowArray();

        if (!$item) {
            return redirect()->to('/piutang')->with('error', 'Data piutang tidak ditemukan.');
        }

        $payments = $db->table('payments p')
            ->select('p.*, u.full_name AS user_name')
            ->join('users u', 'u.id = p.user_id')
            ->where('p.payment_for', 'receivable')
            ->where('p.reference_id', $id)
            ->orderBy('p.payment_date', 'DESC')
            ->get()->getResultArray();

        return view('receivables/show', [
            'title'      => 'Detail Piutang ' . $item['invoice_no'],
            'receivable' => $item,
            'payments'   => $payments,
        ]);
    }

    public function pay(int $id)
    {
        try {
            $service = new PaymentService();
            $service->payReceivable($id, [
                'payment_date'   => $this->request->getPost('payment_date'),
                'amount'         => $this->request->getPost('amount'),
                'payment_method' => $this->request->getPost('payment_method'),
                'notes'          => $this->request->getPost('notes'),
            ], (int) session()->get('user_id'));

            return redirect()->to('/piutang/' . $id)->with('success', 'Pembayaran piutang berhasil dicatat.');
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
