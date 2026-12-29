<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Services\NumberGeneratorService;

class UnitController extends BaseController
{
    public function index()
    {
        $units = db_connect()->table('units')->orderBy('code', 'ASC')->get()->getResultArray();

        return view('master/units/index', [
            'title' => 'Satuan Barang',
            'units' => $units,
        ]);
    }

    public function store()
    {
        $rules = [
            'name' => 'required|max_length[60]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $code = strtolower(trim((string) $this->request->getPost('code')));
        if ($code === '') {
            $code = NumberGeneratorService::generateUnitCode($name);
        } elseif (db_connect()->table('units')->where('code', $code)->get()->getRowArray()) {
            return redirect()->back()->withInput()->with('error', "Kode satuan '{$code}' sudah terdaftar.");
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'code'       => $code,
            'name'       => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        db_connect()->table('units')->insert($data);
        AuditLogModel::record('master', 'unit_created', "Menambah satuan {$data['code']} - {$data['name']}", 'units', (int) db_connect()->insertID());

        return redirect()->to('/master/satuan')->with('success', 'Satuan berhasil ditambahkan.');
    }

    public function storeAjax()
    {
        $db   = db_connect();
        $name = trim((string) $this->request->getPost('name'));
        $code = strtolower(trim((string) $this->request->getPost('code')));

        if ($name === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'        => false,
                'message'   => 'Nama satuan wajib diisi.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($code === '') {
            $code = NumberGeneratorService::generateUnitCode($name);
        }

        if ($db->table('units')->where('code', $code)->get()->getRowArray()) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'        => false,
                'message'   => "Kode satuan '{$code}' sudah terdaftar.",
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'code'       => $code,
            'name'       => $name,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $db->table('units')->insert($data);
        $id = (int) $db->insertID();
        AuditLogModel::record('master', 'unit_created', "Menambah satuan {$code} - {$name}", 'units', $id);

        return $this->response->setJSON([
            'ok'        => true,
            'item'      => ['id' => $id, 'code' => $code, 'name' => $name],
            'csrf_hash' => csrf_hash(),
        ]);
    }
}
