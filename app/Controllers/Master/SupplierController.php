<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Services\NumberGeneratorService;

class SupplierController extends BaseController
{
    public function index()
    {
        $suppliers = db_connect()->table('suppliers')->orderBy('code', 'ASC')->get()->getResultArray();

        return view('master/suppliers/index', [
            'title'     => 'Data Pemasok',
            'suppliers' => $suppliers,
            'nextCode'  => NumberGeneratorService::generateMasterCode('suppliers', 'SUP', 2),
        ]);
    }

    public function store()
    {
        $code = trim((string) $this->request->getPost('code'));
        if ($code === '') {
            $code = NumberGeneratorService::generateMasterCode('suppliers', 'SUP', 2);
        }

        $rules = [
            'name' => 'required|max_length[150]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (db_connect()->table('suppliers')->where('code', $code)->get()->getRowArray()) {
            return redirect()->back()->withInput()->with('error', "Kode pemasok {$code} sudah digunakan.");
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'code'       => $code,
            'name'       => trim((string) $this->request->getPost('name')),
            'phone'      => trim((string) $this->request->getPost('phone')) ?: null,
            'email'      => trim((string) $this->request->getPost('email')) ?: null,
            'address'    => trim((string) $this->request->getPost('address')) ?: null,
            'is_active'  => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        db_connect()->table('suppliers')->insert($data);
        AuditLogModel::record('master', 'supplier_created', "Menambah pemasok {$data['code']} - {$data['name']}", 'suppliers', (int) db_connect()->insertID());

        return redirect()->to('/master/pemasok')->with('success', 'Pemasok berhasil ditambahkan.');
    }
}
