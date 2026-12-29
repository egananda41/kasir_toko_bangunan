<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Services\NumberGeneratorService;

class CustomerController extends BaseController
{
    public function index()
    {
        $customers = db_connect()->table('customers')->orderBy('code', 'ASC')->get()->getResultArray();

        return view('master/customers/index', [
            'title'     => 'Data Pelanggan',
            'customers' => $customers,
            'nextCode'  => NumberGeneratorService::generateMasterCode('customers', 'CUS', 2),
        ]);
    }

    public function store()
    {
        $code = trim((string) $this->request->getPost('code'));
        if ($code === '') {
            $code = NumberGeneratorService::generateMasterCode('customers', 'CUS', 2);
        }

        $rules = [
            'name'         => 'required|max_length[150]',
            'credit_limit' => 'permit_empty|numeric|greater_than_equal_to[0]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (db_connect()->table('customers')->where('code', $code)->get()->getRowArray()) {
            return redirect()->back()->withInput()->with('error', "Kode pelanggan {$code} sudah digunakan.");
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'code'             => $code,
            'name'             => trim((string) $this->request->getPost('name')),
            'phone'            => trim((string) $this->request->getPost('phone')) ?: null,
            'email'            => trim((string) $this->request->getPost('email')) ?: null,
            'address'          => trim((string) $this->request->getPost('address')) ?: null,
            'customer_type'    => trim((string) ($this->request->getPost('customer_type') ?: 'reguler')),
            'discount_percent' => min(100, max(0, (float) ($this->request->getPost('discount_percent') ?: 0))),
            'credit_limit'     => (float) ($this->request->getPost('credit_limit') ?: 0),
            'is_active'        => 1,
            'created_at'       => $now,
            'updated_at'       => $now,
        ];

        db_connect()->table('customers')->insert($data);
        AuditLogModel::record('master', 'customer_created', "Menambah pelanggan {$data['code']} - {$data['name']}", 'customers', (int) db_connect()->insertID());

        return redirect()->to('/master/pelanggan')->with('success', 'Pelanggan berhasil ditambahkan.');
    }
}
