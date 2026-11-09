<?php

namespace App\Controllers;

use App\Libraries\AccountForm;
use App\Models\ResourceModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use App\Validation\FormRules;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Users extends BaseController
{
    public function list(): string
    {
        $users = model(UserModel::class)
            ->select('user.user_id, user.name, user.username, user.email, user.role_id, role.name AS role_name')
            ->select('user.created_by, user.created_at, user.updated_by, user.updated_at')
            ->join('role', 'role.role_id = user.role_id', 'left')
            ->orderBy('user.name')
            ->orderBy('user.user_id')
            ->findAll();

        $grants = model(ResourceModel::class)->grantsByRole();
        $canAssign = can_access(ResourceModel::USER_ASSIGN_ROLE);
        $roles = $canAssign ? array_filter(
            model(RoleModel::class)->orderBy('name')->findAll(),
            static fn (array $role): bool => role_within_scope($role['role_id'], $grants)
        ) : [];

        return view('users', [
            'users' => $users,
            'roles' => $roles,
            'grants' => $grants,
            'canAdd' => can_access(ResourceModel::USER_ADD),
            'canEdit' => can_access(ResourceModel::USER_EDIT),
            'canDelete' => can_access(ResourceModel::USER_DELETE),
            'canAssign' => $canAssign,
            'currentUserId' => (int) session()->get('user_id'),
            'activePage' => 'users',
            'pageTitle' => 'Users',
            'notice' => session()->getFlashdata('user_notice'),
            'error' => session()->getFlashdata('user_error'),
            'roleInput' => session()->getFlashdata('user_role_input'),
        ]);
    }

    public function add(): ResponseInterface
    {
        $path = 'users/new';
        if ($this->request->is('post')) {
            return $this->saveAccount($path, 'userAdd');
        }

        return $this->form($path);
    }

    public function edit(int $userId): ResponseInterface
    {
        $account = $this->findAccount($userId);
        if (! role_within_scope($account['role_id'], model(ResourceModel::class)->grantsByRole())) {
            return permission_denied();
        }

        $path = 'users/' . $userId . '/edit';
        if ($this->request->is('post')) {
            return $this->saveAccount($path, 'userEdit', $userId, $account['role_id']);
        }

        return $this->form($path, $account, $userId);
    }

    public function delete(int $userId): RedirectResponse
    {
        $account = $this->findAccount($userId);
        $actorId = (int) session()->get('user_id');
        if ($userId === $actorId || ! role_within_scope($account['role_id'], model(ResourceModel::class)->grantsByRole())) {
            return permission_denied();
        }

        $redirect = $this->afterAction();
        if (! model(UserModel::class)->deleteAccount($userId, $actorId, $account['role_id'])) {
            return $redirect->with('user_error', 'The user could not be deleted.');
        }

        return $redirect->with('user_notice', 'User deleted.');
    }

    public function assignRole(int $userId): RedirectResponse
    {
        $account = $this->findAccount($userId);
        $actorId = (int) session()->get('user_id');
        $grants = model(ResourceModel::class)->grantsByRole();
        if ($userId === $actorId || ! role_within_scope($account['role_id'], $grants)) {
            return permission_denied();
        }

        $redirect = $this->afterAction();
        $input = $this->request->getPost('role_id');
        if (! $this->validation->run(['role_id' => $input], 'userAssignRole')) {
            return $redirect->with('user_error', $this->validation->getError('role_id'));
        }
        $roleId = $input === '' ? null : (int) $input;
        if (! role_within_scope($roleId, $grants)) {
            return permission_denied();
        }

        $users = model(UserModel::class);
        if (! $users->where('deleted_at', null)->where('role_id', $account['role_id'])
            ->update($userId, ['role_id' => $roleId, 'updated_by' => $actorId])
        ) {
            return $redirect->with('user_error', 'The role could not be assigned.')
                ->with('user_role_input', ['user_id' => $userId, 'role_id' => $roleId]);
        }

        return $redirect->with('user_notice', 'User role updated.');
    }

    private function saveAccount(string $path, string $rules, ?int $userId = null, ?int $roleId = null): RedirectResponse
    {
        $input = AccountForm::input($this->request);
        $account = AccountForm::normalize($input);
        $password = $this->request->getPost('password') ?? '';
        $data = $account + [
            'user_id' => $userId,
            'password' => $password,
            'password_confirmation' => $this->request->getPost('password_confirmation') ?? '',
        ];
        if (! $this->validation->run($data, $rules)) {
            return $this->redirectWithFormErrors($path, $input, $this->validation->getErrors());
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
                $saved = $users->updateAccount($userId, $account, $password === '' ? null : $password, $roleId);
            }
            if ($saved !== false) {
                return $this->afterAction()->with('user_notice', $userId === null ? 'User created.' : 'User updated.');
            }

            $errorCode = (int) db_connect()->error()['code'];
        } catch (DatabaseException $exception) {
            $errorCode = $exception->getCode();
            log_message('error', 'User account save failed with database code {code}.', ['code' => $errorCode]);
        }

        $error = $errorCode === 1062 ? 'That username or email is already in use.' : 'The user could not be saved.';

        return $this->redirectWithFormErrors($path, $input, ['account' => $error]);
    }

    private function afterAction(): RedirectResponse
    {
        return redirect()->to(can_access(ResourceModel::USER_VIEW) ? site_url('users') : site_url());
    }

    private function findAccount(int $userId): array
    {
        $account = model(UserModel::class)->select('name, username, email, role_id')->find($userId);
        if ($account === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $account;
    }

    private function form(string $path, array $account = [], ?int $userId = null): ResponseInterface
    {
        $state = $this->formState($path);

        return $this->response->setBody(view('user_form', [
            'activePage' => 'users',
            'pageTitle' => $userId === null ? 'Create user' : 'Edit user',
            'formPath' => $path,
            'userId' => $userId,
            'account' => array_replace($account, $state['input']),
            'errors' => $state['errors'],
            'passwordRequirements' => FormRules::PASSWORD_REQUIREMENTS,
        ]));
    }
}
