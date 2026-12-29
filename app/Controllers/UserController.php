<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\RoleModel;
use App\Models\UserModel;

class UserController extends BaseController
{
    public function index()
    {
        $userModel = new UserModel();
        return view('users/index', [
            'title' => 'Pengguna & Hak Akses',
            'users' => $userModel->getWithRole(),
        ]);
    }

    public function create()
    {
        $roleModel = new RoleModel();
        return view('users/form', [
            'title' => 'Tambah Pengguna',
            'user'  => null,
            'roles' => $roleModel->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    public function store()
    {
        $rules = [
            'username'  => 'required|min_length[3]|max_length[60]|alpha_dash|is_unique[users.username]',
            'full_name' => 'required|max_length[120]',
            'email'     => 'permit_empty|valid_email|max_length[120]|is_unique[users.email]',
            'role_id'   => 'required|is_natural_no_zero',
            'password'  => 'required|min_length[6]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userModel = new UserModel();
        $data      = [
            'role_id'       => (int) $this->request->getPost('role_id'),
            'username'      => trim((string) $this->request->getPost('username')),
            'full_name'     => trim((string) $this->request->getPost('full_name')),
            'email'         => trim((string) $this->request->getPost('email')) ?: null,
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'is_active'     => (int) ($this->request->getPost('is_active') ? 1 : 0),
        ];

        $userModel->insert($data);
        $newId = (int) $userModel->getInsertID();

        AuditLogModel::record('users', 'user_created', "Menambah pengguna {$data['username']}", 'users', $newId, null, [
            'username'  => $data['username'],
            'full_name' => $data['full_name'],
            'role_id'   => $data['role_id'],
            'is_active' => $data['is_active'],
        ]);

        return redirect()->to('/pengguna')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $userModel = new UserModel();
        $user      = $userModel->find($id);

        if (!$user) {
            return redirect()->to('/pengguna')->with('error', 'Data pengguna tidak ditemukan.');
        }

        $roleModel = new RoleModel();
        return view('users/form', [
            'title' => 'Edit Pengguna',
            'user'  => $user,
            'roles' => $roleModel->orderBy('id', 'ASC')->findAll(),
        ]);
    }

    public function update(int $id)
    {
        $userModel = new UserModel();
        $user      = $userModel->find($id);

        if (!$user) {
            return redirect()->to('/pengguna')->with('error', 'Data pengguna tidak ditemukan.');
        }

        $rules = [
            'username'  => "required|min_length[3]|max_length[60]|alpha_dash|is_unique[users.username,id,{$id}]",
            'full_name' => 'required|max_length[120]',
            'email'     => "permit_empty|valid_email|max_length[120]|is_unique[users.email,id,{$id}]",
            'role_id'   => 'required|is_natural_no_zero',
            'password'  => 'permit_empty|min_length[6]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'role_id'   => (int) $this->request->getPost('role_id'),
            'username'  => trim((string) $this->request->getPost('username')),
            'full_name' => trim((string) $this->request->getPost('full_name')),
            'email'     => trim((string) $this->request->getPost('email')) ?: null,
            'is_active' => (int) ($this->request->getPost('is_active') ? 1 : 0),
        ];

        $newPass = (string) $this->request->getPost('password');
        if ($newPass !== '') {
            $data['password_hash'] = password_hash($newPass, PASSWORD_DEFAULT);
        }

        $userModel->update($id, $data);

        AuditLogModel::record('users', 'user_updated', "Memperbarui pengguna {$data['username']}", 'users', $id, [
            'username'  => $user['username'],
            'full_name' => $user['full_name'],
            'role_id'   => $user['role_id'],
            'is_active' => $user['is_active'],
        ], [
            'username'  => $data['username'],
            'full_name' => $data['full_name'],
            'role_id'   => $data['role_id'],
            'is_active' => $data['is_active'],
            'password_reset' => $newPass !== '',
        ]);

        return redirect()->to('/pengguna')->with('success', 'Data pengguna berhasil diperbarui.');
    }
}
