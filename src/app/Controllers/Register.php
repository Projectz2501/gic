<?php

namespace App\Controllers;

use App\Libraries\AccountForm;
use App\Models\UserModel;
use App\Validation\FormRules;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\ResponseInterface;

class Register extends BaseController
{
    public function add(): ResponseInterface
    {
        if (session()->has('user_id')) {
            return redirect()->to(site_url());
        }
        if ($this->request->is('post')) {
            return $this->register();
        }

        $state = $this->formState('signup');

        return $this->response->setHeader('Cache-Control', 'no-store')->setBody(view('signup', [
            'account' => $state['input'],
            'errors' => $state['errors'],
            'passwordRequirements' => FormRules::PASSWORD_REQUIREMENTS,
        ]));
    }

    private function register(): ResponseInterface
    {
        $input = AccountForm::input($this->request);
        $account = AccountForm::normalize($input);
        $password = $this->request->getPost('password') ?? '';
        $data = $account + [
            'password' => $password,
            'password_confirmation' => $this->request->getPost('password_confirmation') ?? '',
        ];
        if (! $this->validation->run($data, 'register')) {
            return $this->redirectWithFormErrors('signup', $input, $this->validation->getErrors());
        }

        try {
            if (model(UserModel::class)->createAccount($account, $password) !== false) {
                return redirect()->to(site_url('login'))
                    ->with('login_notice', 'Account created. Sign in to continue.');
            }

            $errorCode = (int) db_connect()->error()['code'];
        } catch (DatabaseException $exception) {
            $errorCode = $exception->getCode();
            log_message('error', 'Registration failed with database code {code}.', ['code' => $errorCode]);
        }

        $error = $errorCode === 1062 ? 'That username or email is already in use.' : 'Could not create the account.';

        return $this->redirectWithFormErrors('signup', $input, ['account' => $error]);
    }
}
