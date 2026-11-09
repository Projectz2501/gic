<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Login extends BaseController
{
    // Run password verification even when the identifier does not match an account.
    private const FALLBACK_HASH = '$2y$12$kpZRGtU.arLFA9s9r/0tO.v6/VnrhQP0gEGrMUPE2IJWL.Q5mbG7S';

    public function index(): ResponseInterface
    {
        $session = session();
        if ($session->has('user_id')) {
            return redirect()->to(site_url());
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(view('login', [
                'identifier' => $session->getFlashdata('login_identifier') ?? '',
                'warning' => $session->getFlashdata('login_warning'),
                'notice' => $session->getFlashdata('login_notice'),
            ]));
    }

    public function authenticate(): RedirectResponse
    {
        $session = session();
        if ($session->has('user_id')) {
            return redirect()->to(site_url());
        }

        $identifier = $this->request->getPost('identifier') ?? $this->request->getPost('email');
        $identifier = is_string($identifier) ? strtolower(trim($identifier)) : '';
        $password = $this->request->getPost('password');
        $throttleKey = 'login-' . hash('sha256', $this->request->getIPAddress());

        if (service('throttler')->check($throttleKey, 10, 60)
            && $identifier !== '' && strlen($identifier) <= 100
            && is_string($password) && $password !== '' && strlen($password) <= 72
            && ! str_contains($password, "\0")
        ) {
            $field = str_contains($identifier, '@') ? 'email' : 'username';
            $user = model(UserModel::class)->where($field, $identifier)->first();

            if (password_verify($password, $user['password'] ?? self::FALLBACK_HASH) && $user !== null) {
                $session->regenerate(true);
                $session->set('user_id', (int) $user['user_id']);
                $session->set('role_id', $user['role_id']);

                return redirect()->to(site_url());
            }
        }

        return redirect()->to(site_url('login'))
            ->with('login_identifier', substr($identifier, 0, 100))
            ->with('login_warning', 'Wrong Credentials');
    }

    public function logout(): RedirectResponse
    {
        session()->destroy();

        return redirect()->to(site_url('login'));
    }
}
