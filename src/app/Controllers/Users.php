<?php

namespace App\Controllers;

use App\Models\ResourceModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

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
        if (! $users->update($userId, ['role_id' => $roleId, 'updated_by' => $actorId])) {
            return $redirect->with('user_error', 'The role could not be assigned.');
        }

        return $redirect->with('user_notice', 'User role updated.');
    }
}
