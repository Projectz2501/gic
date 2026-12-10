<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Auth extends BaseController
{
    public function signIn(): ResponseInterface
    {
        $session = session();
        if (is_int($session->get(self::AUTH_USER_ID))) {
            return redirect()->route('dashboard')->withCookies();
        }

        if ($this->request->getMethod() === 'POST') {
            $username = $this->request->getPost('username');
            $password = $this->request->getPost('password');
            // The development toolbar can inspect remaining POST fields.
            $post = service('superglobals')->unsetPost('password')->getPostArray();
            $this->request->setGlobal('post', $post);
            $username = is_string($username) ? trim($username) : '';
            $password = is_string($password) ? $password : '';

            $key = hash('sha256', 'gic-sign-in:' . $this->request->getIPAddress());
            if (! service('throttler')->check($key, 10, 60)) {
                return $this->renderPage('gic/sign_in', [
                    'title'    => lang('Gic.signIn'),
                    'signIn'   => url_to('sign-in'),
                    'username' => '',
                    'errors'   => [lang('Gic.tooManyAttempts')],
                ], 429);
            }

            $credentials = ['username' => $username, 'password' => $password];
            if (! $this->validateData($credentials, 'signIn')) {
                return $this->signInFailed($username, $this->validator->getErrors());
            }

            $userId = model(UserModel::class)->authenticate($username, $password);
            if ($userId === null) {
                return $this->signInFailed($username, [lang('Gic.invalidCredentials')]);
            }

            $session->regenerate(true);
            $session->set(self::AUTH_USER_ID, $userId);

            return redirect()->route('dashboard', [], 303)->withCookies();
        } else {
            helper('form');
            $errors = $session->getFlashdata('signInErrors') ?? validation_errors();

            return $this->renderPage('gic/sign_in', [
                'title'    => lang('Gic.signIn'),
                'signIn'   => url_to('sign-in'),
                'username' => $session->getFlashdata('signInUsername') ?? '',
                'errors'   => $errors,
            ]);
        }
    }

    public function signOut(): RedirectResponse
    {
        $session = session();
        $session->remove(self::AUTH_USER_ID);
        $session->destroy();

        return redirect()->route('content', [], 303)->withCookies();
    }

    private function signInFailed(string $username, array $errors): RedirectResponse
    {
        return redirect()->route('sign-in', [], 303)
            ->with('signInUsername', mb_substr($username, 0, 45))
            ->with('signInErrors', $errors)
            ->withCookies();
    }
}
