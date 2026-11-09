<?php

namespace App\Controllers;

use App\Libraries\AccountForm;
use App\Models\ResourceModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Users extends BaseController
{
    public function index(): string
    {
        $users = model(UserModel::class)
            ->select('user.user_id, user.name, user.username, user.email, user.role_id, role.name AS role_name')
            ->select('user.created_by, user.created_at, user.updated_by, user.updated_at')
            ->join('role', 'role.role_id = user.role_id', 'left')
            ->orderBy('user.name')
            ->orderBy('user.user_id')
            ->findAll();
        $canAssign = can_access(ResourceModel::ACCESS_MANAGE);

        return view('users', [
            'users' => $users,
            'roles' => $canAssign ? model(RoleModel::class)->orderBy('name')->findAll() : [],
            'canAssign' => $canAssign,
            'currentUserId' => (int) session()->get('user_id'),
            'activePage' => 'users',
            'pageTitle' => 'Users',
            'notice' => session()->getFlashdata('user_notice'),
            'error' => session()->getFlashdata('user_error'),
        ]);
    }

    public function edit(?int $userId = null): ResponseInterface
    {
        return $this->form($userId, $userId === null ? [] : $this->findAccount($userId));
    }

    public function save(?int $userId = null): ResponseInterface
    {
        if ($userId !== null) {
            $this->findAccount($userId);
        }

        $account = AccountForm::details($this->request);
        $password = $this->request->getPost('password');
        $errors = AccountForm::errors($account, $password, $this->request->getPost('password_confirmation'), $userId);
        if ($errors !== []) {
            return $this->form($userId, $account, $errors, 422);
        }

        $actorId = (int) session()->get('user_id');
        $account['username'] = $account['username'] === '' ? null : $account['username'];
        $account['updated_by'] = $actorId;
        $users = model(UserModel::class);
        try {
            if ($userId === null) {
                $account['created_by'] = $actorId;
                $saved = $users->createAccount($account, $password);
            } else {
                $saved = $users->updateAccount($userId, $account, $password === '' ? null : $password);
            }

            if ($saved !== false) {
                return redirect()->to(site_url('users'))
                    ->with('user_notice', $userId === null ? 'User created.' : 'User updated.');
            }
            if ((int) db_connect()->error()['code'] !== 1062) {
                return $this->form($userId, $account, ['account' => 'The user could not be saved.'], 500);
            }
        } catch (DatabaseException $exception) {
            if ($exception->getCode() !== 1062) {
                throw $exception;
            }
        }

        return $this->form($userId, $account, ['account' => 'That username or email is already in use.'], 422);
    }

    public function delete(int $userId): RedirectResponse
    {
        $actorId = (int) session()->get('user_id');
        if ($userId === $actorId) {
            return permission_denied();
        }

        $this->findAccount($userId);
        $redirect = redirect()->to(site_url('users'));
        if (! model(UserModel::class)->deleteAccount($userId, $actorId)) {
            return $redirect->with('user_error', 'The user could not be deleted.');
        }

        return $redirect->with('user_notice', 'User deleted.');
    }

    public function assignRole(int $userId): RedirectResponse
    {
        $actorId = (int) session()->get('user_id');
        if ($userId === $actorId) {
            return permission_denied();
        }

        $users = model(UserModel::class);
        if ($users->select('user_id')->find($userId) === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $redirect = redirect()->to(site_url('users'));
        $input = $this->request->getPost('role_id');
        $roleId = $input === '' ? null : filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($roleId === false || ($roleId !== null && model(RoleModel::class)->find($roleId) === null)) {
            return $redirect->with('user_error', 'Select a valid role.');
        }
        if (! $users->where('deleted_at', null)->update($userId, ['role_id' => $roleId, 'updated_by' => $actorId])) {
            return $redirect->with('user_error', 'The role could not be assigned.');
        }

        return $redirect->with('user_notice', 'User role updated.');
    }

    private function findAccount(int $userId): array
    {
        $account = model(UserModel::class)->select('name, username, email')->find($userId);
        if ($account === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $account;
    }

    private function form(?int $userId, array $account, array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setBody(view('user_form', [
            'activePage' => 'users',
            'pageTitle' => $userId === null ? 'Create user' : 'Edit user',
            'userId' => $userId,
            'account' => $account,
            'errors' => $errors,
            'passwordRequirements' => AccountForm::PASSWORD_REQUIREMENTS,
        ]));
    }
}
