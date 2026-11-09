<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\ResponseInterface;

class Register extends BaseController
{
    private const PASSWORD_REQUIREMENTS =
        'Use at least 8 characters with an uppercase letter, a number and a special character. The maximum is 72 bytes.';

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

        $account = [];
        foreach (['name', 'email', 'username'] as $field) {
            $value = $this->request->getPost($field);
            $account[$field] = is_string($value) ? trim($value) : '';
        }
        $account['email'] = strtolower($account['email']);
        $account['username'] = strtolower($account['username']);
        $password = $this->request->getPost('password');
        $confirmation = $this->request->getPost('password_confirmation');

        $users = model(UserModel::class);
        $rules = $users->getValidationRules(['only' => array_keys($account)]);
        $rules['email'] .= '|is_unique[user.email]';
        $rules['username'] = 'required|' . UserModel::USERNAME_RULES . '|is_unique[user.username]';

        $validation = service('validation')->setRules($rules, [
            'email' => ['is_unique' => 'That email is already in use.'],
            'username' => ['is_unique' => 'That username is already in use.'],
        ]);
        $validation->run($account);
        $errors = $validation->getErrors();

        if (! is_string($password) || strlen($password) > 72 || str_contains($password, "\0")
            || preg_match('/\A(?=.*\p{Lu})(?=.*\p{Nd})(?=.*[\p{P}\p{S}]).{8,}\z/us', $password) !== 1
        ) {
            $errors['password'] = self::PASSWORD_REQUIREMENTS;
        }
        if (! is_string($confirmation) || $confirmation !== $password) {
            $errors['password_confirmation'] = 'The passwords do not match.';
        }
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
                'passwordRequirements' => self::PASSWORD_REQUIREMENTS,
            ]));
    }
}
