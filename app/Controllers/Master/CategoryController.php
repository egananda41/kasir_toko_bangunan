<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Services\NumberGeneratorService;

class CategoryController extends BaseController
{
    public function index()
    {
        $categories = db_connect()->table('categories')->orderBy('code', 'ASC')->get()->getResultArray();

        return view('master/categories/index', [
            'title'      => 'Kategori Barang',
            'categories' => $categories,
            'nextCode'   => NumberGeneratorService::generateMasterCode('categories', 'CAT', 2),
        ]);
    }

    public function store()
    {
        $code = trim((string) $this->request->getPost('code'));
        if ($code === '') {
            $code = NumberGeneratorService::generateMasterCode('categories', 'CAT', 2);
        }

        $rules = [
            'name' => 'required|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (db_connect()->table('categories')->where('code', $code)->get()->getRowArray()) {
            return redirect()->back()->withInput()->with('error', "Kode kategori {$code} sudah digunakan.");
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'code'        => $code,
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'created_at'  => $now,
            'updated_at'  => $now,
        ];

        db_connect()->table('categories')->insert($data);
        AuditLogModel::record('master', 'category_created', "Menambah kategori {$data['code']} - {$data['name']}", 'categories', (int) db_connect()->insertID());

        return redirect()->to('/master/kategori')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function storeAjax()
    {
        $db   = db_connect();
        $code = trim((string) $this->request->getPost('code'));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '') {
            $count = $db->table('categories')->countAllResults() + 1;
            $code  = 'CAT-' . str_pad((string) $count, 2, '0', STR_PAD_LEFT);
            while ($db->table('categories')->where('code', $code)->get()->getRowArray()) {
                $count++;
                $code = 'CAT-' . str_pad((string) $count, 2, '0', STR_PAD_LEFT);
            }
        }

        if ($name === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'        => false,
                'message'   => 'Nama kategori wajib diisi.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($db->table('categories')->where('code', $code)->get()->getRowArray()) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'        => false,
                'message'   => "Kode kategori {$code} sudah digunakan.",
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'code'        => $code,
            'name'        => $name,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'created_at'  => $now,
            'updated_at'  => $now,
        ];

        $db->table('categories')->insert($data);
        $id = (int) $db->insertID();
        AuditLogModel::record('master', 'category_created', "Menambah kategori {$code} - {$name}", 'categories', $id);

        return $this->response->setJSON([
            'ok'        => true,
            'item'      => ['id' => $id, 'code' => $code, 'name' => $name],
            'csrf_hash' => csrf_hash(),
        ]);
    }
}
