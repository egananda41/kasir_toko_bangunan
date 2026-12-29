<?php

namespace App\Controllers;

class SaleController extends BaseController
{
    public function index()
    {
        $db        = db_connect();
        $startDate = $this->request->getGet('start_date') ?: date('Y-m-01');
        $endDate   = $this->request->getGet('end_date') ?: date('Y-m-t');
        $payType   = trim((string) $this->request->getGet('payment_type'));

        $builder = $db->table('sales s')
            ->select('s.*, c.name AS customer_name, u.full_name AS cashier_name')
            ->join('customers c', 'c.id = s.customer_id', 'left')
            ->join('users u', 'u.id = s.user_id')
            ->where('DATE(s.sale_date) >=', $startDate)
            ->where('DATE(s.sale_date) <=', $endDate);

        if ($payType !== '') {
            $builder->where('s.payment_type', $payType);
        }

        $sales = $builder->orderBy('s.sale_date', 'DESC')->orderBy('s.id', 'DESC')->get()->getResultArray();

        return view('sales/index', [
            'title'     => 'Riwayat Penjualan',
            'sales'     => $sales,
            'startDate' => $startDate,
            'endDate'   => $endDate,
            'payType'   => $payType,
        ]);
    }

    public function show(int $id)
    {
        $db   = db_connect();
        $sale = $this->findSale($db, $id);

        if (!$sale) {
            return redirect()->to('/penjualan')->with('error', 'Data penjualan tidak ditemukan.');
        }

        return view('sales/show', [
            'title' => 'Detail Penjualan ' . $sale['invoice_no'],
            'sale'  => $sale,
            'items' => $this->findSaleItems($db, $id),
        ]);
    }

    public function receipt(int $id)
    {
        $db   = db_connect();
        $sale = $this->findSale($db, $id);

        if (!$sale) {
            return redirect()->to('/penjualan')->with('error', 'Nota penjualan tidak ditemukan.');
        }

        return view('sales/receipt', [
            'title' => 'Nota ' . $sale['invoice_no'],
            'sale'  => $sale,
            'items' => $this->findSaleItems($db, $id),
        ]);
    }

    public function deliveryNote(int $id)
    {
        $db   = db_connect();
        $sale = $this->findSale($db, $id);

        if (!$sale) {
            return redirect()->to('/penjualan')->with('error', 'Data penjualan tidak ditemukan.');
        }

        return view('sales/delivery_note', [
            'title' => 'Surat Jalan ' . $sale['invoice_no'],
            'sale'  => $sale,
            'items' => $this->findSaleItems($db, $id),
        ]);
    }

    public function invoice(int $id)
    {
        $db   = db_connect();
        $sale = $this->findSale($db, $id);

        if (!$sale) {
            return redirect()->to('/penjualan')->with('error', 'Data penjualan tidak ditemukan.');
        }

        $payments = $db->tableExists('sale_payments')
            ? $db->table('sale_payments')->where('sale_id', $id)->get()->getResultArray()
            : [];

        return view('sales/invoice', [
            'title'    => 'Faktur ' . $sale['invoice_no'],
            'sale'     => $sale,
            'items'    => $this->findSaleItems($db, $id),
            'payments' => $payments,
        ]);
    }

    private function findSale($db, int $id): ?array
    {
        return $db->table('sales s')
            ->select('s.*, c.name AS customer_name, c.phone AS customer_phone, c.address AS customer_address, u.full_name AS cashier_name')
            ->join('customers c', 'c.id = s.customer_id', 'left')
            ->join('users u', 'u.id = s.user_id')
            ->where('s.id', $id)
            ->get()->getRowArray() ?: null;
    }

    private function findSaleItems($db, int $saleId): array
    {
        return $db->table('sale_items si')
            ->select('si.*, pr.code AS product_code, pr.name AS product_name, u.name AS unit_name')
            ->join('products pr', 'pr.id = si.product_id')
            ->join('units u', 'u.id = si.unit_id')
            ->where('si.sale_id', $saleId)
            ->get()->getResultArray();
    }
}
