<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function loginForm()
    {
        return view('auth/login', [
            'title' => 'Login — UD Sumber Rejeki',
        ]);
    }

    public function attemptLogin()
    {
        $rules = [
            'login'    => 'required',
            'password' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Username/email dan kata sandi wajib diisi.');
        }

        $login    = trim((string) $this->request->getPost('login'));
        $password = (string) $this->request->getPost('password');

        $userModel = new UserModel();
        $user      = $userModel->findByLogin($login);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            AuditLogModel::record('auth', 'login_failed', "Percobaan login gagal untuk: {$login}");
            return redirect()->back()->withInput()->with('error', 'Username/email atau kata sandi salah.');
        }

        if ((int) $user['is_active'] !== 1) {
            AuditLogModel::record('auth', 'login_blocked', "Percobaan login ke akun nonaktif: {$login}");
            return redirect()->back()->withInput()->with('error', 'Akun Anda tidak aktif. Hubungi Pemilik.');
        }

        $session = session();
        $session->regenerate();
        $session->set([
            'is_logged_in' => true,
            'user_id'      => (int) $user['id'],
            'username'     => $user['username'],
            'full_name'    => $user['full_name'],
            'email'        => $user['email'],
            'role_id'      => (int) $user['role_id'],
            'role_slug'    => $user['role_slug'],
            'role_name'    => $user['role_name'],
        ]);

        $userModel->update($user['id'], [
            'last_login_at' => date('Y-m-d H:i:s'),
        ]);

        AuditLogModel::record('auth', 'login_success', 'Login berhasil', 'users', (int) $user['id']);

        return redirect()->to('/dashboard')->with('success', 'Selamat datang, ' . $user['full_name'] . '!');
    }

    public function logout()
    {
        AuditLogModel::record('auth', 'logout', 'Logout dari sistem');
        session()->destroy();

        return redirect()->to('/login')->with('success', 'Anda berhasil keluar dari sistem.');
    }
}
