<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class Authenticated implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): ?ResponseInterface
    {
        $session = session();
        $userId = $session->get('user_id');
        if ($userId === null) {
            return redirect()->to(site_url('login'));
        }

        // Refresh the session role so assignments take effect for active sessions.
        $user = model(UserModel::class)->select('role_id')->find($userId);
        if ($user === null) {
            $session->destroy();

            return redirect()->to(site_url('login'));
        }

        $session->set('role_id', $user['role_id']);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): ResponseInterface
    {
        return $response->setHeader('Cache-Control', 'no-store');
    }
}
