<?php

namespace App\Controllers;

use App\Models\RoleModel;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Roles extends BaseController
{
    private const ID_RANGE = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];

    public function index(): ResponseInterface
    {
        return $this->denyUnlessAllowed('ROLE_LIST') ?? redirect()->route('roles-list');
    }

    public function list(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ROLE_LIST')) !== null) {
            return $denial;
        }

        $model = model(RoleModel::class);
        $roles = $this->listRows($model->administrationPage());
        $pager = $model->pager;

        return $this->renderPage('roles/list', [
            'title'            => lang('Roles.title'),
            'rows'             => $roles,
            'listColumns'      => [
                'name' => lang('Roles.name'),
                'status_name' => lang('Roles.status'),
            ],
            'recordLinkColumn' => 'name',
            'addUrl'           => $this->hasAdministratorResource('ROLE_ADD') ? url_to('roles-add') : null,
            'addLabel'         => lang('Roles.add'),
            'showActions'      => $this->hasAdministratorResource('ROLE_EDIT') || $this->hasAdministratorResource('ROLE_DELETE'),
            'emptyMessage'     => lang('Roles.empty'),
            'pagination'      => $pager->links(),
            'dataTableUrl'     => url_to('roles-data'),
            'dataTableStart'   => ($pager->getCurrentPage() - 1) * $pager->getPerPage(),
        ]);
    }

    public function ajax_list(): ResponseInterface
    {
        if (! $this->hasAdministratorResource('ROLE_LIST')) {
            $status = is_int(session()->get(self::AUTH_USER_ID)) ? 403 : 401;

            return $this->response->noCache()->setStatusCode($status)->setJSON(['error' => lang('Gic.accessDenied')]);
        }

        $table = model(RoleModel::class)->administrationDataTable($this->request->getGet());
        $table['data'] = array_map(static fn (array $role): array => [
            'name'        => $role['name'],
            'status_name' => $role['status_name'],
            'viewUrl'     => $role['viewUrl'],
            'actions'     => view('gic/crud/actions', $role['actions']),
        ], $this->listRows($table['data']));

        return $this->response->noCache()->setJSON($table);
    }

    public function view(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ROLE_VIEW')) !== null) {
            return $denial;
        }

        $role = $this->findRole($id);
        $model = model(RoleModel::class);
        $assigned = $model->grantedResourceIds((int) $role['role_id']);

        return $this->renderPage('roles/frmview', [
            'title'         => lang('Roles.view'),
            'titleInCard'   => true,
            'detailFields'  => array_filter([
                lang('Roles.name') => $role['name'],
                lang('Roles.status') => $role['status_name'],
                lang('Gic.created') => $role['created_at'],
                lang('Gic.createdBy') => $role['created_by_name'],
                lang('Gic.updated') => $role['updated_at'],
                lang('Gic.updatedBy') => $role['updated_by_name'],
            ], static fn ($value): bool => $value !== null),
            'detailActions' => $this->writeActions($role),
            'groups'        => $this->resourceGroups($model->resources(), $assigned, $assigned, (bool) $role['is_administrator'], false),
            'backUrl'       => url_to($this->backRoute()),
            'backLabel'     => lang('Roles.back'),
        ]);
    }

    public function add(): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ROLE_ADD')) !== null) {
            return $denial;
        }

        $formUrl = url_to('roles-add');
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, null);
        } else {
            return $this->renderForm('roles/frmadd', $formUrl, null);
        }
    }

    public function edit(string $id): ResponseInterface
    {
        if (($denial = $this->denyUnlessAllowed('ROLE_EDIT')) !== null) {
            return $denial;
        }

        $role = $this->findRole($id);
        if ($role['status_code'] === ST_DELETED) {
            return $this->renderPage('gic/page', ['title' => lang('Roles.noLongerEditable')], 409);
        }

        $formUrl = url_to('roles-edit', $role['role_id']);
        if ($this->request->getMethod() === 'POST') {
            return $this->save($formUrl, (int) $role['role_id']);
        } else {
            return $this->renderForm('roles/frmedit', $formUrl, $role);
        }
    }

    public function delete(string $id): ResponseInterface
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setStatusCode(405)->setHeader('Allow', 'POST');
        }

        if (($denial = $this->denyUnlessAllowed('ROLE_DELETE')) !== null) {
            return $denial;
        }

        $roleId = (int) $this->findRole($id)['role_id'];
        try {
            $error = model(RoleModel::class)->markDeleted($roleId, $this->actorId());
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not change role {id} to DELETED.', ['id' => $roleId]);
            $error = 'deleteFailed';
        }

        if ($error !== null) {
            $destination = $this->hasAdministratorResource('ROLE_VIEW') ? url_to('roles-view', $roleId) : url_to($this->backRoute());

            return redirect()->to($destination, 303)
                ->with('message', $this->notice($error, 'alert-danger'))
                ->withCookies();
        }

        return $this->success('deletedRole');
    }

    private function save(string $formUrl, ?int $roleId): RedirectResponse
    {
        $name = $this->request->getPost('name');
        $status = $this->request->getPost('status_id');
        $selected = $this->parseResourceIds($this->request->getPost('resource_ids') ?? []);
        $values = [
            'name'      => is_string($name) ? trim($name) : '',
            'status_id' => is_string($status) ? $status : '',
        ];
        $errors = [];
        if (! $this->validateData($values, 'rolesForm')) {
            $errors = $this->validator->getErrors();
        }
        if ($selected === null) {
            $errors['resources'] = lang('Roles.invalidResources');
        }
        if ($errors !== []) {
            return $this->formFailure($formUrl, $values, $selected ?? [], 'checkFields', $errors);
        }

        try {
            $error = model(RoleModel::class)->saveRole($roleId, $this->actorId(), $values['name'], (int) $values['status_id'], $selected);
        } catch (DatabaseException $exception) {
            log_message('error', 'Could not save managed role.');
            $error = 'saveFailed';
        }

        if ($error !== null) {
            $field = match ($error) {
                'nameTaken'        => 'name',
                'invalidStatus'    => 'status_id',
                'invalidResources' => 'resources',
                default            => null,
            };

            return $this->formFailure(
                $formUrl,
                $values,
                $selected,
                $field === null ? $error : 'checkFields',
                $field === null ? [] : [$field => lang('Roles.' . $error)],
            );
        }

        return $this->success($roleId === null ? 'createdRole' : 'updatedRole');
    }

    private function renderForm(string $view, string $formUrl, ?array $role): ResponseInterface
    {
        helper('form');
        $errors = validation_errors();
        $model = model(RoleModel::class);
        $statuses = $model->editableStatuses();
        $selected = $role === null ? [] : $model->grantedResourceIds((int) $role['role_id']);
        $protected = (bool) ($role['is_administrator'] ?? false);
        $priorChecked = old('resource_ids', $selected, false);
        $checked = $this->parseResourceIds($priorChecked) ?? [];
        // withInput() always stores POST, including submissions with zero checked boxes.
        if (old('role_form', null, false) === '1' && old('resource_ids', null, false) === null) {
            $checked = [];
        }
        $name = $protected ? $role['name'] : old('name', $role['name'] ?? '', false);
        $status = $protected ? $role['status_id'] : old('status_id', $role['status_id'] ?? array_key_first($statuses), false);

        return $this->renderPage($view, [
            'title'       => lang($role === null ? 'Roles.add' : 'Roles.edit'),
            'titleInCard' => true,
            'saveLabel'   => lang('Roles.save'),
            'formUrl'     => $formUrl,
            'backUrl'     => url_to($this->backRoute()),
            'form_values' => ['name' => is_scalar($name) ? (string) $name : '', 'status_id' => is_scalar($status) ? (string) $status : ''],
            'statuses'    => $statuses,
            'protected'   => $protected,
            'groups'      => $this->resourceGroups($model->resources(), $selected, $checked, $protected, true),
            'errors'      => $errors,
            'firstTab'    => isset($errors['resources']) ? 'role-resources-tab' : 'role-details-tab',
            'tabsScript'  => base_url('assets/js/role-form.js'),
        ]);
    }

    private function formFailure(string $url, array $values, array $resourceIds, string $message, array $errors): RedirectResponse
    {
        $validation = service('validation');
        foreach ($errors as $field => $error) {
            $validation->setError($field, $error);
        }

        // Record only fields this form accepts and allow an empty selection to survive a redirect.
        $post = [
            'name'         => mb_substr($values['name'], 0, 100),
            'status_id'    => substr($values['status_id'], 0, 10),
            'resource_ids' => $resourceIds,
            'role_form'    => '1',
        ];
        service('superglobals')->setPostArray($post);
        $this->request->setGlobal('post', $post);

        return redirect()->to($url, 303)
            ->withInput()
            ->with('message', $this->notice($message, 'alert-danger'))
            ->withCookies();
    }

    private function resourceGroups(array $resources, array $existing, array $checked, bool $administrator, bool $editing): array
    {
        $groups = [];
        foreach ($resources as $resource) {
            $id = (int) $resource['resource_id'];
            $assigned = in_array($id, $existing, true);
            if (! $editing && ! $assigned) {
                continue;
            }

            $required = $administrator && $resource['required_for_administrator'];
            $available = $resource['status_code'] === ST_ACTIVE;
            $resource['checked'] = $required || ($available ? in_array($id, $checked, true) : $assigned);
            $resource['disabled'] = $required || ! $available;
            $resource['availability'] = $available ? null : $resource['status_name'];
            $groups[$resource['module']][] = $resource;
        }

        return $groups;
    }

    private function parseResourceIds(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $ids = [];
        foreach ($raw as $value) {
            $id = filter_var($value, FILTER_VALIDATE_INT, self::ID_RANGE);
            if ($id === false) {
                return null;
            }
            $ids[$id] = $id;
        }

        return array_values($ids);
    }

    private function writeActions(array $role): array
    {
        $editable = $role['status_code'] !== ST_DELETED;

        return [
            'editLabel'   => lang('Roles.edit'),
            'deleteLabel' => lang('Roles.delete'),
            'editUrl'   => $editable && $this->hasAdministratorResource('ROLE_EDIT') ? url_to('roles-edit', $role['role_id']) : null,
            'deleteUrl' => $editable && ! $role['is_administrator'] && $this->hasAdministratorResource('ROLE_DELETE')
                ? url_to('roles-delete', $role['role_id']) : null,
        ];
    }

    private function listRows(array $roles): array
    {
        $canView = $this->hasAdministratorResource('ROLE_VIEW');
        foreach ($roles as &$role) {
            $role['viewUrl'] = $canView ? url_to('roles-view', $role['role_id']) : null;
            $role['actions'] = $this->writeActions($role);
        }
        unset($role);

        return $roles;
    }

    private function success(string $message): RedirectResponse
    {
        return redirect()->route($this->backRoute(), [], 303)
            ->with('message', $this->notice($message, 'alert-success'))
            ->withCookies();
    }

    private function notice(string $key, string $class): array
    {
        return ['class' => $class, 'message' => lang('Roles.' . $key)];
    }

    private function backRoute(): string
    {
        return $this->hasAdministratorResource('ROLE_LIST') ? 'roles-list' : 'content';
    }

    private function actorId(): int
    {
        return session()->get(self::AUTH_USER_ID);
    }

    private function findRole(string $id): array
    {
        $roleId = filter_var($id, FILTER_VALIDATE_INT, self::ID_RANGE);
        $role = $roleId === false ? null : model(RoleModel::class)->administrationRecord($roleId);
        if ($role === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $role;
    }

    private function denyUnlessAllowed(string $resource): ?ResponseInterface
    {
        if (! is_int(session()->get(self::AUTH_USER_ID))) {
            return redirect()->route('sign-in');
        }

        if (! $this->hasAdministratorResource($resource)) {
            return $this->renderPage('gic/page', ['title' => lang('Gic.accessDenied')], 403);
        }

        return null;
    }
}
