<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userRole = (string) session()->get('role_slug');
        $allowed  = is_array($arguments) ? $arguments : [];

        if (!in_array($userRole, $allowed, true)) {
            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/html/error_403', ['requiredRoles' => $allowed]));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }
}
