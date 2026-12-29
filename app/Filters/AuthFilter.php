<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if ($session->get('is_logged_in') !== true) {
            return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $userId = (int) $session->get('user_id');
        if ($userId <= 0) {
            $session->destroy();
            return redirect()->to('/login')->with('error', 'Sesi tidak valid. Silakan login kembali.');
        }

        $userModel = new UserModel();
        $user      = $userModel->find($userId);

        if (!$user || (int) $user['is_active'] !== 1) {
            $session->destroy();
            return redirect()->to('/login')->with('error', 'Akun Anda telah dinonaktifkan. Hubungi Pemilik.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }
}
