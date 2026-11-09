<?php

namespace App\Controllers;

use App\Libraries\AccountForm;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\ResponseInterface;

class Register extends BaseController
{
    public function index(): ResponseInterface
    {
        if (session()->has('user_id')) {
            return redirect()->to(site_url());
        }

        return $this->form();
    }

    public function create(): ResponseInterface
    {
        if (session()->has('user_id')) {
            return redirect()->to(site_url());
        }

        $account = AccountForm::details($this->request);
        $password = $this->request->getPost('password');
        $confirmation = $this->request->getPost('password_confirmation');
        $users = model(UserModel::class);
        $errors = AccountForm::errors($account, $password, $confirmation);
        if ($errors !== []) {
            return $this->form($account, $errors, 422);
        }

        try {
            if ($users->createAccount($account, $password) !== false) {
                return redirect()->to(site_url('login'))
                    ->with('login_notice', 'Account created. Sign in to continue.');
            }

            if ((int) db_connect()->error()['code'] !== 1062) {
                return $this->form($account, ['account' => 'Could not create the account.'], 500);
            }
        } catch (DatabaseException $exception) {
            if ($exception->getCode() !== 1062) {
                throw $exception;
            }
        }

        return $this->form($account, ['account' => 'That username or email is already in use.'], 422);
    }

    private function form(array $account = [], array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(view('signup', [
                'account' => $account,
                'errors' => $errors,
                'passwordRequirements' => AccountForm::PASSWORD_REQUIREMENTS,
            ]));
    }
}
