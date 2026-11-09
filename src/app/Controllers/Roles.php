<?php

namespace App\Controllers;

use App\Models\ResourceModel;
use App\Models\RoleModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Roles extends BaseController
{
    public function list(): string
    {
        $resources = model(ResourceModel::class);
        $byId = array_column($resources->orderBy('module')->orderBy('code')->findAll(), 'code', 'resource_id');

        return view('roles', [
            'activePage' => 'roles',
            'pageTitle' => 'Roles',
            'roles' => model(RoleModel::class)->orderBy('name')->findAll(),
            'resources' => $byId,
            'grants' => $resources->grantsByRole(),
            'canAdd' => can_access(ResourceModel::ROLE_ADD),
            'canEdit' => can_access(ResourceModel::ROLE_EDIT),
            'notice' => session()->getFlashdata('role_notice'),
        ]);
    }

    public function add(): ResponseInterface
    {
        $path = 'roles/new';
        $grants = model(ResourceModel::class)->grantsByRole();
        if ($this->request->is('post')) {
            return $this->saveRole($path, 'roleAdd', $grants);
        }

        return $this->form($path, $grants);
    }

    public function edit(int $roleId): ResponseInterface
    {
        $role = model(RoleModel::class)->find($roleId);
        if ($role === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $grants = model(ResourceModel::class)->grantsByRole();
        if ($role['name'] === RoleModel::ADMINISTRATOR || ! role_within_scope($roleId, $grants)) {
            return permission_denied();
        }

        $path = 'roles/' . $roleId . '/edit';
        if ($this->request->is('post')) {
            return $this->saveRole($path, 'roleEdit', $grants, $roleId);
        }

        return $this->form($path, $grants, $role);
    }

    private function saveRole(string $path, string $rules, array $grants, ?int $roleId = null): RedirectResponse
    {
        $name = $this->request->getPost('name');
        $name = is_string($name) ? $name : '';
        $selected = $this->request->getPost('resources') ?? [];
        $input = ['name' => $name, 'resources' => is_array($selected) ? array_filter($selected, 'is_scalar') : []];
        $name = trim($name);
        if (! $this->validation->run(['role_id' => $roleId, 'name' => $name, 'resources' => $selected], $rules)) {
            return $this->redirectWithFormErrors($path, $input, $this->validation->getErrors());
        }

        $resourceIds = array_values(array_unique(array_map('intval', $selected)));
        if (array_diff($resourceIds, $grants[session()->get('role_id')] ?? []) !== []) {
            return permission_denied();
        }

        try {
            if (model(RoleModel::class)->saveWithResources($roleId, $name, $resourceIds)) {
                return redirect()->to(can_access(ResourceModel::ROLE_VIEW) ? site_url('roles') : site_url())
                    ->with('role_notice', 'Role saved.');
            }
        } catch (DatabaseException $exception) {
            log_message('error', 'Role save failed with database code {code}.', ['code' => $exception->getCode()]);
        }

        return $this->redirectWithFormErrors($path, $input, ['role' => 'The role could not be saved. Check that the name is unique.']);
    }

    private function form(string $path, array $grants, array $role = []): ResponseInterface
    {
        $state = $this->formState($path);
        $roleId = $role['role_id'] ?? null;
        $allowedIds = $grants[session()->get('role_id')] ?? [];
        $modules = [];
        if ($allowedIds !== []) {
            $resources = model(ResourceModel::class)->whereIn('resource_id', $allowedIds)
                ->orderBy('module')->orderBy('code')->findAll();
            foreach ($resources as $resource) {
                $modules[$resource['module']][] = $resource;
            }
        }

        return $this->response->setBody(view('role_form', [
            'activePage' => 'roles',
            'pageTitle' => $roleId === null ? 'Create role' : 'Edit role',
            'formPath' => $path,
            'name' => $state['input']['name'] ?? $role['name'] ?? '',
            'selected' => array_map('intval', $state['input']['resources'] ?? $grants[$roleId] ?? []),
            'errors' => $state['errors'],
            'modules' => $modules,
        ]));
    }
}
