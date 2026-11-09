<?php

namespace App\Controllers;

use App\Models\ResourceModel;
use App\Models\RoleModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class Roles extends BaseController
{
    public function index(): string
    {
        $assignments = [];
        foreach (db_connect()->table('role_resource')->get()->getResultArray() as $grant) {
            $assignments[$grant['role_id']][] = (int) $grant['resource_id'];
        }

        return view('roles', [
            'activePage' => 'roles',
            'pageTitle' => 'Roles',
            'roles' => model(RoleModel::class)->orderBy('name')->findAll(),
            'resources' => model(ResourceModel::class)->orderBy('code')->findAll(),
            'assignments' => $assignments,
            'notice' => session()->getFlashdata('role_notice'),
            'error' => session()->getFlashdata('role_error'),
        ]);
    }

    public function save(?int $roleId = null): RedirectResponse
    {
        $roles = model(RoleModel::class);
        if ($roleId !== null) {
            $role = $roles->find($roleId);
            if ($role === null) {
                throw PageNotFoundException::forPageNotFound();
            }
            if ($role['name'] === RoleModel::ADMINISTRATOR) {
                return permission_denied();
            }
        }

        $redirect = redirect()->to(site_url('roles'));
        $name = $this->request->getPost('name');
        $name = is_string($name) ? trim($name) : '';
        if ($name === '' || mb_strlen($name) > 100) {
            return $redirect->with('role_error', 'Enter a role name of up to 100 characters.');
        }

        $selected = $this->request->getPost('resources') ?? [];
        if (! is_array($selected)) {
            return $redirect->with('role_error', 'Select permissions from the resource list.');
        }
        $resourceIds = array_map(static fn ($value) => filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]), $selected);
        $availableIds = model(ResourceModel::class)->findColumn('resource_id') ?? [];
        if (in_array(false, $resourceIds, true) || array_diff($resourceIds, $availableIds) !== []) {
            return $redirect->with('role_error', 'Select permissions from the resource list.');
        }

        if (! $roles->saveWithResources($roleId, $name, array_values(array_unique($resourceIds)))) {
            return $redirect->with('role_error', 'The role could not be saved. Use a unique role name.');
        }

        return $redirect->with('role_notice', 'Role saved.');
    }
}
